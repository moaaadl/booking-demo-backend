<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur pour la gestion des événements côté admin.
 * 
 * Permet aux administrateurs de visualiser et gérer tous les événements.
 */
class AdminEventController extends Controller
{
    /**
     * Liste tous les événements (tous organisateurs confondus).
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $search = $request->get('search', '');

        $query = Evenement::with(['organisateur.user', 'categorie'])
            ->when($search, function ($q) use ($search) {
                return $q->where('titre', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });

        $events = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $events,
            'message' => 'Liste des événements récupérée avec succès'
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
        $event = Evenement::with(['organisateur.user', 'categorie', 'tickets'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $event,
            'message' => 'Détails de l\'événement récupérés avec succès'
        ], 200);
    }

    /**
     * Met à jour le statut d'un événement (approuver/rejeter).
     * 
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:en_attente,approuve,annule',
        ]);

        $event = Evenement::findOrFail($id);
        $event->statut = $request->statut;
        $event->save();

        return response()->json([
            'success' => true,
            'data' => $event,
            'message' => 'Statut de l\'événement mis à jour avec succès'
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
            'message' => 'Événement supprimé avec succès'
        ], 200);
    }
}
