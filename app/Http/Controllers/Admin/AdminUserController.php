<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Contrôleur pour la gestion des utilisateurs côté admin.
 * 
 * Permet aux administrateurs de visualiser et gérer tous les utilisateurs.
 */
class AdminUserController extends Controller
{
    /**
     * Liste tous les utilisateurs.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $search = $request->get('search', '');
        $role = $request->get('role', '');

        $query = User::with(['organisateur'])
            ->when($search, function ($q) use ($search) {
                return $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->when($role, function ($q) use ($role) {
                return $q->where('role', $role);
            });

        $users = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users,
            'message' => 'Liste des utilisateurs récupérée avec succès'
        ], 200);
    }

    /**
     * Affiche les détails d'un utilisateur spécifique.
     * 
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $user = User::with([
            'organisateur',
            'reservationTickets',
            'reservationEspaces'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $user,
            'message' => 'Détails de l\'utilisateur récupérés avec succès'
        ], 200);
    }

    /**
     * Met à jour le rôle d'un utilisateur.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateRole(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'role' => 'required|in:client,organisateur,admin',
        ]);

        $user = User::findOrFail($id);
        $user->role = $request->role;
        $user->save();

        return response()->json([
            'success' => true,
            'data' => $user,
            'message' => 'Rôle de l\'utilisateur mis à jour avec succès'
        ], 200);
    }

    /**
     * Supprime un utilisateur.
     * 
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        // Empêcher l'auto-suppression
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas supprimer votre propre compte'
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur supprimé avec succès'
        ], 200);
    }
}
