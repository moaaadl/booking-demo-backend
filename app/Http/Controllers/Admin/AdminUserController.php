<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur pour la gestion des utilisateurs côté admin.
 *
 * Permet aux administrateurs de visualiser et gérer tous les utilisateurs,
 * avec des KPI, des filtres par rôle/statut/search, et des actions de suspension.
 */
class AdminUserController extends Controller
{
    /**
     * Liste tous les utilisateurs avec filtres et statistiques.
     *
     * Query params:
     *   role    — filtre par rôle (client | organisateur | admin)
     *   status  — filtre par statut (active | suspended)
     *   search  — recherche dans name et email
     *   per_page — éléments par page (défaut 15)
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $search = $request->get('search', '');
        $role = $request->get('role', '');
        $status = $request->get('status', '');

        $query = User::withCount([
            'reservationTickets as reservation_tickets_count',
            'reservationEspaces as reservation_espaces_count',
        ])
            ->where('role', '!=', 'admin')
            ->when($search, fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            )
            ->when($role, function ($q) use ($role) {
                if ($role === 'clients') {
                    return $q->where('role', 'client');
                } elseif ($role === 'organisateurs') {
                    return $q->where('role', 'organisateur');
                }

                return $q->where('role', $role);
            })
            ->when($status === 'active', fn ($q) => $q->where('is_suspended', false))
            ->when($status === 'suspended', fn ($q) => $q->where('is_suspended', true));

        $users = $query->latest()->paginate($perPage);

        $stats = [
            'total' => User::where('role', '!=', 'admin')->count(),
            'clients' => User::where('role', 'client')->count(),
            'organisateurs' => User::where('role', 'organisateur')->count(),
            'suspendus' => User::where('role', '!=', 'admin')->where('is_suspended', true)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => AdminUserResource::collection($users),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'stats' => $stats,
            ],
            'message' => 'Liste des utilisateurs récupérée avec succès',
        ], 200);
    }

    /**
     * Affiche les détails d'un utilisateur spécifique.
     */
    public function show(int $id): JsonResponse
    {
        $user = User::withCount([
            'reservationTickets as reservation_tickets_count',
            'reservationEspaces as reservation_espaces_count',
        ])
            ->with(['organisateur'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new AdminUserResource($user),
            'message' => "Détails de l'utilisateur récupérés avec succès",
        ], 200);
    }

    /**
     * Met à jour le rôle d'un utilisateur.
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
            'data' => new AdminUserResource($user),
            'message' => "Rôle de l'utilisateur mis à jour avec succès",
        ], 200);
    }

    /**
     * Suspend un utilisateur — désactive son accès à la plateforme.
     *
     * PUT /api/admin/users/{id}/suspend
     */
    public function suspend(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas suspendre votre propre compte',
            ], 400);
        }

        $user->is_suspended = true;
        $user->save();

        return response()->json([
            'success' => true,
            'data' => new AdminUserResource($user),
            'message' => 'Utilisateur suspendu avec succès',
        ], 200);
    }

    /**
     * Lève la suspension d'un utilisateur — restaure son accès.
     *
     * PUT /api/admin/users/{id}/unsuspend
     */
    public function unsuspend(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->is_suspended = false;
        $user->save();

        return response()->json([
            'success' => true,
            'data' => new AdminUserResource($user),
            'message' => 'Suspension levée avec succès',
        ], 200);
    }

    /**
     * Supprime un utilisateur.
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas supprimer votre propre compte',
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur supprimé avec succès',
        ], 200);
    }
}
