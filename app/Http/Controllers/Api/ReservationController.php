<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Evenement;
use App\Models\Notification;
use App\Models\PaiementEvenement;
use App\Models\ReservationTicket;
use App\Models\Ticket;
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

            // Create ReservationTicket
            $reservation = ReservationTicket::create([
                'user_id' => $request->user()->id,
                'evenement_id' => $evenement->id,
                'reference' => 'RES-'.strtoupper(Str::random(10)),
                'nb_tickets' => $validated['nb_tickets'],
                'montant_total' => $montantTotal,
                'statut' => 'en_attente',
            ]);

            // Create Tickets
            for ($i = 0; $i < $validated['nb_tickets']; $i++) {
                Ticket::create([
                    'reservation_id' => $reservation->id,
                    'numero' => 'TKT-'.strtoupper(Str::random(8)),
                    'statut' => 'valide',
                ]);
            }

            // Create Paiement row
            PaiementEvenement::create([
                'reservation_id' => $reservation->id,
                'montant' => $montantTotal,
                'methode' => $validated['methode_paiement'],
                'statut' => 'en_attente',
            ]);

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

        // Notify the buyer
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

        // Fire organizer notifications — isolated so a failure here never breaks the reservation response
        try {
            $totalSold = ReservationTicket::where('evenement_id', $evenement->id)
                ->where('statut', '!=', 'annule')
                ->sum('nb_tickets');

            $nb = $validated['nb_tickets'];
            Notification::create([
                'user_id' => $evenement->organisateur_id,
                'titre' => $nb === 1 ? '1 billet vendu' : "{$nb} billets vendus",
                'message' => "{$nb} billet(s) vendu(s) pour « {$evenement->titre} ». Revenu : ".number_format($montantTotal, 0, ',', ' ').' MAD.',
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
            // Notification failure is non-fatal — log and continue
            Log::warning('Organizer notification failed: '.$e->getMessage());
        }

        return response()->json([
            'message' => 'Reservation created successfully',
            'data' => $reservation,
        ], 201);
    }

    /**
     * Download the ticket as PDF
     */
    public function download($id)
    {
        $reservation = ReservationTicket::with(['evenement', 'user'])->findOrFail($id);

        if (auth()->id() !== $reservation->user_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $html = view('pdf.ticket', compact('reservation'))->render();
        $pdf = Pdf::loadHTML($html);

        return $pdf->download('ticket-'.$reservation->reference.'.pdf');
    }
}
