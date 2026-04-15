<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminReservationResource;
use App\Http\Resources\AdminSpaceReservationResource;
use App\Models\Evenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReservationController extends Controller
{
    /**
     * Liste toutes les réservations avec KPI et filtres.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $status = $request->get('status', '');
        $eventId = $request->get('event_id', '');

        // Handle frontend tab statuses
        if ($status === 'confirmees') {
            $status = 'confirme';
        }
        if ($status === 'en_attente') {
            $status = 'en_attente';
        }
        if ($status === 'annulees') {
            $status = 'annule';
        }

        $query = ReservationTicket::with([
            'user',
            'evenement',
            'paiement',
        ]);

        if ($status) {
            $query->where('statut', $status);
        }

        if ($eventId) {
            $query->where('evenement_id', $eventId);
        }

        $reservations = $query->latest()->paginate($perPage);

        // Calculate KPIs
        $stats = [
            'total' => ReservationTicket::count(),
            'confirmees' => ReservationTicket::where('statut', 'confirme')->count(),
            'en_attente' => ReservationTicket::where('statut', 'en_attente')->count(),
            'annulees' => ReservationTicket::where('statut', 'annule')->count(),
        ];

        // Fetch events for the dropdown filter
        $events = Evenement::select('id', 'titre')->get();

        return response()->json([
            'success' => true,
            'data' => AdminReservationResource::collection($reservations),
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
                'stats' => $stats,
                'events' => $events,
            ],
            'message' => 'Liste des réservations récupérée avec succès',
        ], 200);
    }

    /**
     * Affiche les détails d'une réservation de ticket.
     */
    public function showTicketReservation(int $id): JsonResponse
    {
        $reservation = ReservationTicket::with([
            'user',
            'evenement',
            'paiement',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new AdminReservationResource($reservation),
            'message' => 'Détails de la réservation récupérés avec succès',
        ], 200);
    }

    /**
     * Affiche les détails d'une réservation d'espace.
     */
    public function showSpaceReservation(int $id): JsonResponse
    {
        $reservation = ReservationEspace::with([
            'user',
            'espace',
            'paiement',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new AdminSpaceReservationResource($reservation),
            'message' => 'Détails de la réservation d\'espace récupérés avec succès',
        ], 200);
    }

    /**
     * Met à jour le statut d'une réservation de ticket.
     */
    public function updateTicketStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:en_attente,confirme,annule',
        ]);

        $reservation = ReservationTicket::findOrFail($id);
        $reservation->statut = $request->statut;
        $reservation->save();

        return response()->json([
            'success' => true,
            'data' => new AdminReservationResource($reservation->load(['user', 'evenement', 'paiement'])),
            'message' => 'Statut de la réservation mis à jour avec succès',
        ], 200);
    }

    /**
     * Exporte les réservations au format CSV.
     *
     * @return StreamedResponse
     */
    public function export(Request $request)
    {
        $status = $request->get('status', '');
        $eventId = $request->get('event_id', '');
        $search = $request->get('search', '');

        // Handle frontend tab statuses
        if ($status === 'confirmees') {
            $status = 'confirme';
        }
        if ($status === 'en_attente') {
            $status = 'en_attente';
        }
        if ($status === 'annulees') {
            $status = 'annule';
        }

        $query = ReservationTicket::with([
            'user',
            'evenement',
            'paiement',
        ]);

        if ($status) {
            $query->where('statut', $status);
        }

        if ($eventId) {
            $query->where('evenement_id', $eventId);
        }

        if ($search) {
            $query->whereHas('user', function ($userQuery) use ($search) {
                $userQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $headers = [
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reservations.csv"',
            'Expires' => '0',
            'Pragma' => 'public',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // Add BOM to fix UTF-8 in Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Référence',
                'Client',
                'Email',
                'Événement',
                'Billets',
                'Total (EUR)',
                'Moyen de paiement',
                'Statut',
                'Date de réservation',
            ], ';');

            $query->chunk(200, function ($reservations) use ($handle) {
                foreach ($reservations as $r) {
                    $ref = '#EV-'.str_pad($r->id, 4, '0', STR_PAD_LEFT);
                    $clientName = $r->user ? $r->user->name : 'N/A';
                    $clientEmail = $r->user ? $r->user->email : 'N/A';
                    $eventName = $r->evenement ? $r->evenement->titre : 'N/A';
                    $payment = $r->paiement ? strtoupper($r->paiement->methode ?? 'N/A') : 'N/A';
                    $date = $r->created_at ? $r->created_at->format('Y-m-d H:i:s') : 'N/A';

                    fputcsv($handle, [
                        $ref,
                        $clientName,
                        $clientEmail,
                        $eventName,
                        $r->nb_tickets,
                        $r->montant_total,
                        $payment,
                        $r->statut,
                        $date,
                    ], ';');
                }
            });

            fclose($handle);
        }, 200, $headers);
    }
}
