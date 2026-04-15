<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * Contrôleur pour les événements récents du dashboard admin.
 *
 * Retourne les 5 derniers événements avec leurs revenus calculés
 * depuis les paiements complétés associés.
 */
class RecentEventsController extends Controller
{
    private const PAID_PAYMENT_STATUSES = ['paye', 'completed'];

    private const EVENT_STATUS_LABELS = [
        'publie' => 'Publié',
        'en_cours' => 'En cours',
        'planifie' => 'Planifié',
        'termine' => 'Terminé',
        'annule' => 'Annulé',
        'signale' => 'Signalé',
        // Legacy values kept for backward compatibility
        'approuve' => 'Publié',
        'en_attente' => 'Planifié',
    ];

    /**
     * Retourne les 5 événements les plus récents.
     */
    public function index(): JsonResponse
    {
        $events = Evenement::with(['organisateur', 'reservationTickets.paiement'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function (Evenement $event) {
                // Calculer les revenus réels depuis les paiements validés
                $revenue = $event->reservationTickets
                    ->filter(fn ($r) => $r->paiement !== null)
                    ->sum(fn ($r) => in_array($r->paiement->statut, self::PAID_PAYMENT_STATUSES, true)
                        ? (float) $r->paiement->montant
                        : 0
                    );

                $statusLabel = self::EVENT_STATUS_LABELS[$event->statut] ?? ucfirst((string) $event->statut);

                return [
                    'id' => $event->id,
                    'thumbnail' => $event->image
                        ? (str_starts_with($event->image, 'http')
                            ? $event->image
                            : asset('storage/'.$event->image))
                        : null,
                    'name' => $event->titre,
                    'date' => $event->date_debut
                        ? Carbon::parse($event->date_debut)->format('Y-m-d')
                        : null,
                    'revenue' => $revenue,
                    'status' => $statusLabel,
                    'statut_raw' => $event->statut,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $events,
            'message' => 'Événements récents récupérés avec succès',
        ], 200);
    }
}
