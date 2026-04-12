<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\PaiementEvenement;
use Illuminate\Http\JsonResponse;

/**
 * Contrôleur pour les événements récents du dashboard admin.
 *
 * Retourne les 5 derniers événements avec leurs revenus calculés
 * depuis les paiements complétés associés.
 */
class RecentEventsController extends Controller
{
    /**
     * Retourne les 5 événements les plus récents.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        $events = Evenement::with(['organisateur', 'reservationTickets.paiement'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function (Evenement $event) {
                // Calculer les revenus réels depuis les paiements complétés
                $revenue = $event->reservationTickets
                    ->filter(fn($r) => $r->paiement !== null)
                    ->sum(fn($r) => $r->paiement->statut === 'completed'
                        ? (float) $r->paiement->montant
                        : 0
                    );

                // Mapper le statut DB vers un label affichable
                $statusMap = [
                    'approuve'   => 'Actif',
                    'en_attente' => 'Draft',
                    'annule'     => 'Complet',
                ];

                return [
                    'id'        => $event->id,
                    'thumbnail' => $event->image
                        ? (str_starts_with($event->image, 'http')
                            ? $event->image
                            : asset('storage/' . $event->image))
                        : null,
                    'name'      => $event->titre,
                    'date'      => $event->date_debut
                        ? \Carbon\Carbon::parse($event->date_debut)->format('Y-m-d')
                        : null,
                    'revenue'   => $revenue,
                    'status'    => $statusMap[$event->statut] ?? 'Draft',
                    'statut_raw' => $event->statut,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $events,
            'message' => 'Événements récents récupérés avec succès',
        ], 200);
    }
}
