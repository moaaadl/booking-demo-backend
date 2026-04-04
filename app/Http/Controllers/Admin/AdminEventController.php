<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminEventResource;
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
    /**
     * Liste tous les événements avec filtres optionnels.
     *
     * Query params:
     *   status   — filtre sur la colonne `statut`
     *   category — filtre sur la colonne `categorie_id`
     *   search   — recherche dans titre et description
     *   per_page — nombre d'items par page (défaut 15)
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage  = (int) $request->get('per_page', 15);
        $search   = $request->get('search', '');
        $status   = $request->get('status', '');
        $category = $request->get('category', '');

        $query = Evenement::with(['organisateur', 'categorie'])
            ->withCount('reservationTickets as reservationTickets_count')
            ->when($search, fn ($q) => $q
                ->where('titre', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
            )
            ->when($status, fn ($q) => $q->where('statut', $status))
            ->when($category, fn ($q) => $q->where('categorie_id', $category));

        $events = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => AdminEventResource::collection($events),
            'meta'    => [
                'current_page' => $events->currentPage(),
                'last_page'    => $events->lastPage(),
                'per_page'     => $events->perPage(),
                'total'        => $events->total(),
            ],
            'message' => 'Liste des événements récupérée avec succès',
        ], 200);
    }

    /**
     * Affiche les détails d'un événement spécifique.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $event = Evenement::with(['organisateur', 'categorie'])
            ->withCount('reservationTickets as reservationTickets_count')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => new AdminEventResource($event),
            'message' => "Détails de l'événement récupérés avec succès",
        ], 200);
    }

    /**
     * Met à jour le statut d'un événement.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:publie,planifie,en_cours,termine,annule',
        ]);

        $event = Evenement::findOrFail($id);
        $event->statut = $request->statut;
        $event->save();

        return response()->json([
            'success' => true,
            'data'    => new AdminEventResource($event->load(['organisateur', 'categorie'])),
            'message' => "Statut de l'événement mis à jour avec succès",
        ], 200);
    }

    /**
     * Supprime un événement.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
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

