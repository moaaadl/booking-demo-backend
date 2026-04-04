<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReservationTicket;
use App\Models\ReservationEspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur pour la gestion des réservations côté admin.
 * 
 * Permet aux administrateurs de visualiser toutes les réservations (événements et espaces).
 */
class AdminReservationController extends Controller
{
    /**
     * Liste toutes les réservations (tickets et espaces).
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $type = $request->get('type', 'all'); // 'all', 'tickets', 'espaces'
        $search = $request->get('search', '');

        $data = [];

        // Réservations de tickets
        if ($type === 'all' || $type === 'tickets') {
            $ticketReservations = ReservationTicket::with([
                'user',
                'ticket.evenement',
                'paiement'
            ])
                ->when($search, function ($q) use ($search) {
                    return $q->whereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate($perPage);

            $data['ticket_reservations'] = $ticketReservations;
        }

        // Réservations d'espaces
        if ($type === 'all' || $type === 'espaces') {
            $spaceReservations = ReservationEspace::with([
                'user',
                'espace',
                'paiement'
            ])
                ->when($search, function ($q) use ($search) {
                    return $q->whereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate($perPage);

            $data['space_reservations'] = $spaceReservations;
        }

        // Statistiques générales
        $stats = [
            'total_ticket_reservations' => ReservationTicket::count(),
            'total_space_reservations' => ReservationEspace::count(),
            'pending_ticket_reservations' => ReservationTicket::where('statut', 'en_attente')->count(),
            'confirmed_ticket_reservations' => ReservationTicket::where('statut', 'confirme')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
            'statistics' => $stats,
            'message' => 'Liste des réservations récupérée avec succès'
        ], 200);
    }

    /**
     * Affiche les détails d'une réservation de ticket.
     * 
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function showTicketReservation(int $id): JsonResponse
    {
        $reservation = ReservationTicket::with([
            'user',
            'ticket.evenement',
            'paiement'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $reservation,
            'message' => 'Détails de la réservation récupérés avec succès'
        ], 200);
    }

    /**
     * Affiche les détails d'une réservation d'espace.
     * 
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function showSpaceReservation(int $id): JsonResponse
    {
        $reservation = ReservationEspace::with([
            'user',
            'espace',
            'paiement'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $reservation,
            'message' => 'Détails de la réservation récupérés avec succès'
        ], 200);
    }

    /**
     * Met à jour le statut d'une réservation de ticket.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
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
            'data' => $reservation,
            'message' => 'Statut de la réservation mis à jour avec succès'
        ], 200);
    }
}
