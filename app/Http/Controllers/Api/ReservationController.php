<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(\App\Http\Requests\StoreReservationRequest $request)
    {
        $validated = $request->validated();

        $evenement = \App\Models\Evenement::findOrFail($validated['evenement_id']);

        // Count sold tickets
        $soldTickets = \App\Models\ReservationTicket::where('evenement_id', $evenement->id)
            ->where('statut', '!=', 'annule')
            ->sum('nb_tickets');

        $availableSeats = $evenement->capacite - $soldTickets;

        if ($availableSeats < $validated['nb_tickets']) {
            return response()->json([
                'message' => 'Not enough seats available.',
                'available_seats' => $availableSeats
            ], 422);
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $montantTotal = $evenement->prix * $validated['nb_tickets'];

            // Create ReservationTicket
            $reservation = \App\Models\ReservationTicket::create([
                'user_id' => $request->user()->id,
                'evenement_id' => $evenement->id,
                'reference' => 'RES-' . strtoupper(\Illuminate\Support\Str::random(10)),
                'nb_tickets' => $validated['nb_tickets'],
                'montant_total' => $montantTotal,
                'statut' => 'en_attente',
            ]);

            // Create Tickets
            for ($i = 0; $i < $validated['nb_tickets']; $i++) {
                \App\Models\Ticket::create([
                    'reservation_ticket_id' => $reservation->id,
                    'uuid' => (string)\Illuminate\Support\Str::uuid(),
                    'numero' => 'TKT-' . strtoupper(\Illuminate\Support\Str::random(8)),
                    'statut' => 'valide',
                ]);
            }

            // Create Paiements row
            \App\Models\Paiement::create([
                'reservation_ticket_id' => $reservation->id,
                'reference_transaction' => 'TXN-' . strtoupper(\Illuminate\Support\Str::random(12)), // Dummy or pending
                'montant' => $montantTotal,
                'methode' => $validated['methode_paiement'],
                'statut' => 'en_attente',
                'type_reservation' => 'ticket',
            ]);

            \Illuminate\Support\Facades\DB::commit();

            // Generate QR code as SVG (no imagick needed)
            try {
                $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(200)->generate($reservation->reference);
                $qrCodeBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrCode);
                $reservation->qr_code = $qrCodeBase64;
                $reservation->save();
            } catch (\Exception $qrException) {
                // QR code generation failed, but reservation is still valid
                \Illuminate\Support\Facades\Log::warning('QR code generation failed', [
                    'reservation_id' => $reservation->id,
                    'error' => $qrException->getMessage()
                ]);
            }

            return response()->json([
                'message' => 'Reservation created successfully',
                'data' => $reservation
            ], 201);

        }
        catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Reservation failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Reservation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download the ticket as PDF
     */
    public function download($id)
    {
        $reservation = \App\Models\ReservationTicket::with(['evenement', 'user'])->findOrFail($id);

        if (auth()->id() !== $reservation->user_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $html = view('pdf.ticket', compact('reservation'))->render();
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);

        return $pdf->download('ticket-' . $reservation->reference . '.pdf');
    }
}
