<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Evenement;
use App\Models\Notification;
use App\Models\PaiementEvenement;
use App\Models\ReservationTicket;
use App\Models\Ticket;
use App\Services\AdminBroadcastService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ReservationController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReservationRequest $request)
    {
        $validated = $request->validated();

        $evenement = Evenement::findOrFail($validated['evenement_id']);

        // Count sold tickets
        $soldTickets = ReservationTicket::where('evenement_id', $evenement->id)
            ->where('statut', '!=', 'annule')
            ->sum('nb_tickets');

        $availableSeats = $evenement->capacite - $soldTickets;

        if ($availableSeats < $validated['nb_tickets']) {
            return response()->json([
                'message' => 'Not enough seats available.',
                'available_seats' => $availableSeats,
            ], 422);
        }

        try {
            DB::beginTransaction();

            $montantTotal = $evenement->prix * $validated['nb_tickets'];
            $isFree = $evenement->prix == 0;

            // Create ReservationTicket
            $reservation = ReservationTicket::create([
                'user_id' => $request->user()->id,
                'evenement_id' => $evenement->id,
                'reference' => 'RES-'.strtoupper(Str::random(10)),
                'nb_tickets' => $validated['nb_tickets'],
                'montant_total' => $montantTotal,
                'statut' => $isFree ? 'confirme' : 'en_attente',
            ]);

            // Create Tickets
            for ($i = 0; $i < $validated['nb_tickets']; $i++) {
                Ticket::create([
                    'reservation_id' => $reservation->id,
                    'numero' => 'TKT-'.strtoupper(Str::random(8)),
                    'statut' => 'valide',
                ]);
            }

            // Only create a payment record for paid events
            if (!$isFree) {
                PaiementEvenement::create([
                    'reservation_id' => $reservation->id,
                    'montant' => $montantTotal,
                    'methode' => $validated['methode_paiement'],
                    'statut' => 'en_attente',
                ]);
            }

            DB::commit();

            // Generate QR code base64 string
            $qrCode = QrCode::format('svg')->size(200)->generate($reservation->reference);
            $qrCodeBase64 = 'data:image/svg+xml;base64,'.base64_encode($qrCode);

            // Store it in the reservation
            $reservation->qr_code = $qrCodeBase64;
            $reservation->save();

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Reservation failed',
                'error' => $e->getMessage(),
            ], 500);
        }

        // For free events the reservation is confirmed immediately — notify now.
        // For paid events, notifications fire in PaymentController after payment succeeds.
        if ($isFree) {
            try {
                Notification::create([
                    'user_id' => $reservation->user_id,
                    'titre' => 'Réservation confirmée',
                    'message' => "Votre réservation de {$validated['nb_tickets']} billet(s) pour « {$evenement->titre} » a bien été enregistrée. Référence : {$reservation->reference}.",
                    'type' => 'reservation_confirmed',
                    'lu' => false,
                ]);
            } catch (\Exception $e) {
                Log::warning('Buyer notification failed: '.$e->getMessage());
            }

            try {
                $totalSold = ReservationTicket::where('evenement_id', $evenement->id)
                    ->where('statut', '!=', 'annule')
                    ->sum('nb_tickets');

                $nb = $validated['nb_tickets'];
                Notification::create([
                    'user_id' => $evenement->organisateur_id,
                    'titre' => $nb === 1 ? '1 place réservée' : "{$nb} places réservées",
                    'message' => "{$nb} place(s) réservée(s) gratuitement pour « {$evenement->titre} ».",
                    'type' => 'ticket_sold',
                    'lu' => false,
                ]);

                if ($evenement->capacite > 0) {
                    $fillRate = ($totalSold / $evenement->capacite) * 100;
                    $prevFillRate = (($totalSold - $nb) / $evenement->capacite) * 100;
                    if ($fillRate >= 90 && $prevFillRate < 90) {
                        Notification::create([
                            'user_id' => $evenement->organisateur_id,
                            'titre' => 'Événement presque complet',
                            'message' => "« {$evenement->titre} » est rempli à ".round($fillRate).'%. Il ne reste que '.($evenement->capacite - $totalSold).' place(s).',
                            'type' => 'capacity_alert',
                            'lu' => false,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Organizer notification failed: '.$e->getMessage());
            }
        }

        // Broadcast real-time activity to admin dashboard
        try {
            $userName = $request->user()->name ?? 'Un utilisateur';
            AdminBroadcastService::broadcastActivity([
                'id'            => 'ticket_'.$reservation->id,
                'type'          => 'info',
                'color'         => 'blue',
                'action'        => "R\u00e9servation confirm\u00e9e pour \u00ab {$evenement->titre} \u00bb par {$userName}",
                'timestamp'     => $reservation->created_at->toIso8601String(),
                'relative_time' => 'il y a quelques secondes',
            ]);
        } catch (\Throwable) {
            // Non-blocking
        }

        return response()->json([
            'message' => 'Reservation created successfully',
            'data' => $reservation,
        ], 201);
    }

    /**
     * Cancel (delete) a pending reservation that the user owns.
     * Only allowed while statut = 'en_attente' — confirmed reservations cannot be cancelled here.
     */
    public function cancel($id)
    {
        $reservation = ReservationTicket::findOrFail($id);

        if ($reservation->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($reservation->statut !== 'en_attente') {
            return response()->json(['message' => 'Only pending reservations can be cancelled.'], 422);
        }

        DB::transaction(function () use ($reservation) {
            $reservation->tickets()->delete();
            $reservation->paiement()->delete();
            $reservation->delete();
        });

        return response()->json(['message' => 'Reservation cancelled.']);
    }

    /**
     * Download the ticket as PDF
     */
    public function download($id)
    {
        $reservation = ReservationTicket::with([
            'evenement.categorie',
            'user',
            'tickets',
        ])->findOrFail($id);

        if (auth()->id() !== $reservation->user_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $pdf = Pdf::loadView('pdf.ticket', compact('reservation'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('ticket-' . $reservation->reference . '.pdf');
    }
}
