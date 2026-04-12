<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminReservationResource;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contrôleur pour la gestion des réservations côté admin.
 * 
 * Permet aux administrateurs de visualiser toutes les réservations (événements et espaces).
 */
class AdminReservationController extends Controller
{
    /**
     * Liste toutes les réservations de tickets avec filtres, stats KPI, et pagination.
     *
     * GET /api/admin/reservations?status=&event_id=&search=&page=&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $status = $request->get('status');       // confirme | en_attente | annule
        $eventId = $request->get('event_id');
        $search = $request->get('search', '');

        $query = ReservationTicket::with(['user', 'evenement', 'paiement'])
            ->when($status, function ($q) use ($status) {
                return $q->where('statut', $status);
            })
            ->when($eventId, function ($q) use ($eventId) {
                return $q->where('evenement_id', $eventId);
            })
            ->when($search, function ($q) use ($search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest();

        $reservations = $query->paginate($perPage);

        // KPI statistics — always computed on the full dataset (no filters)
        $stats = [
            'total'      => ReservationTicket::count(),
            'confirmees' => ReservationTicket::where('statut', 'confirme')->count(),
            'en_attente' => ReservationTicket::where('statut', 'en_attente')->count(),
            'annulees'   => ReservationTicket::where('statut', 'annule')->count(),
        ];

        return response()->json([
            'success'    => true,
            'data'       => AdminReservationResource::collection($reservations),
            'pagination' => [
                'current_page' => $reservations->currentPage(),
                'last_page'    => $reservations->lastPage(),
                'per_page'     => $reservations->perPage(),
                'total'        => $reservations->total(),
            ],
            'statistics' => $stats,
        ]);
    }

    /**
     * Exporter les réservations en CSV.
     *
     * GET /api/admin/reservations/export-csv?status=&event_id=&search=
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $status = $request->get('status');
        $eventId = $request->get('event_id');
        $search = $request->get('search', '');

        $reservations = ReservationTicket::with(['user', 'evenement', 'paiement'])
            ->when($status, fn($q) => $q->where('statut', $status))
            ->when($eventId, fn($q) => $q->where('evenement_id', $eventId))
            ->when($search, function ($q) use ($search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->get();

        $filename = 'reservations_' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($reservations) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header row
            fputcsv($handle, [
                'Référence',
                'Client',
                'Email',
                'Événement',
                'Billets',
                'Montant Total',
                'Méthode Paiement',
                'Statut',
                'Date',
            ], ';');

            foreach ($reservations as $r) {
                fputcsv($handle, [
                    $r->reference,
                    $r->user?->name ?? 'N/A',
                    $r->user?->email ?? 'N/A',
                    $r->evenement?->titre ?? 'N/A',
                    $r->nb_tickets,
                    number_format($r->montant_total, 2, ',', ' '),
                    strtoupper($r->paiement?->methode ?? 'N/A'),
                    $r->statut,
                    $r->created_at?->format('d/m/Y H:i'),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Liste simplifiée des événements pour le filtre dropdown.
     *
     * GET /api/admin/reservations/events-list
     */
    public function eventsList(): JsonResponse
    {
        $events = Evenement::select('id', 'titre')
            ->whereHas('reservationTickets')
            ->orderBy('titre')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $events,
        ]);
    }

    /**
     * Affiche les détails d'une réservation de ticket.
     */
    public function showTicketReservation(int $id): JsonResponse
    {
        $reservation = ReservationTicket::with([
            'user',
            'evenement',
            'paiement'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => new AdminReservationResource($reservation),
        ]);
    }

    /**
     * Affiche les détails d'une réservation d'espace.
     */
    public function showSpaceReservation(int $id): JsonResponse
    {
        $reservation = \App\Models\ReservationEspace::with([
            'user',
            'espace',
            'paiement'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $reservation,
        ]);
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
            'data'    => $reservation,
            'message' => 'Statut de la réservation mis à jour avec succès'
        ], 200);
    }
}
