<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminEventResource;
use App\Models\Categorie;
use App\Models\Evenement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur pour la gestion des événements côté admin.
 *
 * Permet aux administrateurs de visualiser et gérer tous les événements
 * avec filtrage par statut, catégorie et recherche plein-texte.
 */
class AdminEventController extends Controller
{
    private const SIGNALES_STATUSES = ['signale', 'annule'];

    /**
     * Liste tous les événements avec filtres optionnels.
     *
     * Query params:
     *   status   — filtre sur la colonne `statut`
     *   category — filtre sur la colonne `categorie_id`
     *   search   — recherche dans titre et description
     *   per_page — nombre d'items par page (défaut 15)
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $search = $request->get('search', '');
        $status = $request->get('status', '');
        $category = $request->get('category', '');

        $query = Evenement::with(['organisateur', 'categorie'])
            ->withCount('reservationTickets as reservationTickets_count')
            ->when($search, fn ($q) => $q
                ->where('titre', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
            )
            ->when($status, function ($q) use ($status) {
                if ($status === 'actifs') {
                    return $q->whereIn('statut', ['publie', 'en_cours']);
                } elseif ($status === 'en_attente') {
                    return $q->whereIn('statut', ['planifie', 'en_attente']);
                } elseif ($status === 'signales') {
                    return $q->whereIn('statut', self::SIGNALES_STATUSES);
                }

                return $q->where('statut', $status);
            })
            ->when($category, fn ($q) => $q->where('categorie_id', $category));

        $events = $query->latest()->paginate($perPage);

        $stats = [
            'total' => Evenement::count(),
            'actifs' => Evenement::whereIn('statut', ['publie', 'en_cours'])->count(),
            'en_attente' => Evenement::whereIn('statut', ['planifie', 'en_attente'])->count(),
            'signales' => Evenement::whereIn('statut', self::SIGNALES_STATUSES)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => AdminEventResource::collection($events),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
                'stats' => $stats,
                'categories' => Categorie::select('id', 'nom')->get(),
            ],
            'message' => 'Liste des événements récupérée avec succès',
        ], 200);
    }

    /**
     * Affiche les détails d'un événement spécifique.
     */
    public function show(int $id): JsonResponse
    {
        $event = Evenement::with(['organisateur', 'categorie'])
            ->withCount('reservationTickets as reservationTickets_count')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new AdminEventResource($event),
            'message' => "Détails de l'événement récupérés avec succès",
        ], 200);
    }

    /**
     * Met à jour le statut d'un événement (endpoint générique).
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:publie,planifie,en_attente,en_cours,termine,annule,signale',
        ]);

        $event = Evenement::findOrFail($id);
        $event->statut = $request->statut;
        $event->save();

        return response()->json([
            'success' => true,
            'data' => new AdminEventResource($event->load(['organisateur', 'categorie'])),
            'message' => "Statut de l'événement mis à jour avec succès",
        ], 200);
    }

    /**
     * Approuve un événement — passe le statut à `publie` (actif).
     *
     * PUT /api/admin/events/{id}/approve
     */
    public function approve(int $id): JsonResponse
    {
        $event = Evenement::findOrFail($id);
        $event->statut = 'publie';
        $event->save();

        return response()->json([
            'success' => true,
            'data' => new AdminEventResource($event->load(['organisateur', 'categorie'])),
            'message' => 'Événement approuvé et publié avec succès',
        ], 200);
    }

    /**
     * Rejette un événement — passe le statut à `annule`.
     *
     * PUT /api/admin/events/{id}/reject
     */
    public function reject(int $id): JsonResponse
    {
        $event = Evenement::findOrFail($id);
        $event->statut = 'annule';
        $event->save();

        return response()->json([
            'success' => true,
            'data' => new AdminEventResource($event->load(['organisateur', 'categorie'])),
            'message' => 'Événement rejeté avec succès',
        ], 200);
    }

    /**
     * Signale un événement — passe le statut à `signale`.
     *
     * PUT /api/admin/events/{id}/flag
     */
    public function flag(int $id): JsonResponse
    {
        $event = Evenement::findOrFail($id);
        $event->statut = 'signale';
        $event->save();

        return response()->json([
            'success' => true,
            'data' => new AdminEventResource($event->load(['organisateur', 'categorie'])),
            'message' => 'Événement signalé avec succès',
        ], 200);
    }

    /**
     * Supprime un événement.
     */
    public function destroy(int $id): JsonResponse
    {
        $event = Evenement::findOrFail($id);
        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Événement supprimé avec succès',
        ], 200);
    }
}

