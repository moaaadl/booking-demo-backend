<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReservationEspace;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur pour la gestion des espaces côté admin.
 *
 * Permet aux administrateurs de visualiser et gérer tous les espaces
 * avec filtrage par statut, type et recherche plein-texte.
 */
class AdminSpaceController extends Controller
{
    private const STATUS_LABELS = [
        'disponible'  => 'Disponible',
        'occupe'      => 'Occupé',
        'maintenance' => 'Maintenance',
    ];

    /**
     * Liste tous les espaces avec filtres optionnels.
     *
     * Query params:
     *   status   — filtre sur la colonne `statut`
     *   type     — filtre sur la colonne `type`
     *   search   — recherche dans title, city, adresse
     *   per_page — nombre d'items par page (défaut 15)
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $search  = $request->get('search', '');
        $status  = $request->get('status', '');
        $type    = $request->get('type', '');

        $query = Space::with(['organisateur'])
            ->withCount(['reservations as bookings_count' => fn ($q) => $q->where('statut', '!=', 'annule')])
            ->withSum(['reservations as revenue' => fn ($q) => $q->where('statut', '!=', 'annule')], 'montant_total')
            ->when($search, fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('adresse', 'like', "%{$search}%")
            )
            ->when($status, fn ($q) => $q->where('statut', $status))
            ->when($type,   fn ($q) => $q->where('type', $type));

        $spaces = $query->latest()->paginate($perPage);

        // Global stats
        $stats = [
            'total'       => Space::count(),
            'disponibles' => Space::where('statut', 'disponible')->count(),
            'occupes'     => Space::where('statut', 'occupe')->count(),
            'maintenance' => Space::where('statut', 'maintenance')->count(),
            'total_revenus' => (float) ReservationEspace::where('statut', '!=', 'annule')->sum('montant_total'),
        ];

        // Distinct types for filter dropdown
        $types = Space::distinct()->pluck('type')->filter()->values();

        $items = $spaces->getCollection()->map(function (Space $space) {
            $firstPhoto = null;
            if ($space->photos) {
                $decoded    = json_decode($space->photos, true);
                $firstPhoto = is_array($decoded) && count($decoded) > 0 ? $decoded[0] : null;
            }

            return [
                'id'             => $space->id,
                'title'          => $space->title,
                'type'           => $space->type,
                'city'           => $space->city,
                'adresse'        => $space->adresse,
                'capacite'       => $space->capacite,
                'price_per_day'  => (float) $space->price_per_day,
                'statut'         => $space->statut,
                'statut_label'   => self::STATUS_LABELS[$space->statut] ?? ucfirst((string) $space->statut),
                'thumbnail'      => $firstPhoto,
                'bookings_count' => (int) $space->bookings_count,
                'revenue'        => (float) ($space->revenue ?? 0),
                'organizer_name' => $space->organisateur?->user?->name ?? '—',
                'created_at'     => $space->created_at?->format('d M Y'),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'data'          => $items,
                'current_page'  => $spaces->currentPage(),
                'last_page'     => $spaces->lastPage(),
                'per_page'      => $spaces->perPage(),
                'total'         => $spaces->total(),
            ],
            'meta' => [
                'current_page' => $spaces->currentPage(),
                'last_page'    => $spaces->lastPage(),
                'total'        => $spaces->total(),
                'stats'        => $stats,
                'types'        => $types,
            ],
            'message' => 'Liste des espaces récupérée avec succès',
        ], 200);
    }

    /**
     * Met à jour le statut d'un espace.
     *
     * PATCH /api/admin/spaces/{id}/status
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:disponible,occupe,maintenance',
        ]);

        $space         = Space::findOrFail($id);
        $space->statut = $request->statut;
        $space->save();

        return response()->json([
            'success' => true,
            'message' => 'Statut de l\'espace mis à jour avec succès',
        ], 200);
    }

    /**
     * Supprime un espace.
     *
     * DELETE /api/admin/spaces/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $space = Space::findOrFail($id);
        $space->delete();

        return response()->json([
            'success' => true,
            'message' => 'Espace supprimé avec succès',
        ], 200);
    }
}
