<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesOrganisateur;
use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\ReservationEspace;
use App\Models\Space;
use App\Services\AdminBroadcastService;
use Illuminate\Http\Request;

class OrganizerSpaceController extends Controller
{
    use ResolvesOrganisateur;

    /**
     * GET /organizer/spaces
     * List organizer's spaces with booking count + revenue
     */
    public function index(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([
                'data'  => [],
                'stats' => [
                    'total_spaces'   => 0,
                    'total_revenue'  => 0,
                    'total_bookings' => 0,
                ],
            ]);
        }

        $query = Space::where('organisateur_id', $organisateur->user_id)
            ->withCount(['reservations as bookings_count' => function ($q) {
                $q->where('statut', '!=', 'annule');
            }])
            ->withSum(['reservations as revenue' => function ($q) {
                $q->where('statut', '!=', 'annule');
            }], 'montant_total');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('statut', $request->input('status'));
        }

        $spaces = $query->orderBy('created_at', 'desc')->paginate(10);

        // Stats
        $spaceIds = Space::where('organisateur_id', $organisateur->user_id)->pluck('id');

        $total_revenue = ReservationEspace::whereIn('espace_id', $spaceIds)
            ->where('statut', '!=', 'annule')
            ->sum('montant_total');

        $total_bookings = ReservationEspace::whereIn('espace_id', $spaceIds)
            ->where('statut', '!=', 'annule')
            ->count();

        $items = collect($spaces->items())->map(function ($space) {
            $data = $space->toArray();
            
            // Append aggregate fields from query
            $data['bookings_count'] = $space->bookings_count ?? 0;
            $data['revenue'] = $space->revenue ?? 0;

            $rawPhotos = is_string($space->photos) ? json_decode($space->photos, true) : $space->photos;
            $photos = [];
            if (is_array($rawPhotos)) {
                foreach ($rawPhotos as $photoUrl) {
                    if ($photoUrl) {
                        if (str_contains($photoUrl, '/storage/')) {
                            $path = substr($photoUrl, strpos($photoUrl, '/storage/') + 9);
                            $photos[] = asset('storage/' . $path);
                        } elseif (str_starts_with($photoUrl, 'http')) {
                            $photos[] = $photoUrl;
                        } else {
                            $photos[] = asset('storage/' . $photoUrl);
                        }
                    }
                }
            }
            $data['photos'] = empty($photos) && empty($rawPhotos) ? [] : (!empty($photos) ? $photos : $rawPhotos);
            $data['cover_image'] = is_array($data['photos']) && count($data['photos']) > 0 ? $data['photos'][0] : null;
            
            return $data;
        });

        return response()->json([
            'data'  => $items,
            'meta'  => [
                'current_page' => $spaces->currentPage(),
                'last_page'    => $spaces->lastPage(),
                'total'        => $spaces->total(),
            ],
            'stats' => [
                'total_spaces'   => Space::where('organisateur_id', $organisateur->user_id)->count(),
                'total_revenue'  => (float) $total_revenue,
                'total_bookings' => (int) $total_bookings,
            ],
        ]);
    }

    /**
     * POST /organizer/spaces
     * Create a new space
     */
    public function store(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $validated = $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'type'          => 'required|string|max:100',
            'city'          => 'required|string|max:100',
            'adresse'       => 'required|string|max:255',
            'price_per_day' => 'required|numeric|min:0',
            'capacite'      => 'required|integer|min:1',
            'superficie'    => 'nullable|numeric|min:0',
            'photos'        => 'nullable|array',
            'photos.*'      => 'string',
        ]);

        $photos = null;
        if (! empty($validated['photos'])) {
            $photos = json_encode($validated['photos']);
        }

        $space = Space::create([
            'organisateur_id' => $organisateur->user_id,
            'title'           => $validated['title'],
            'description'     => $validated['description'] ?? null,
            'type'            => $validated['type'],
            'city'            => $validated['city'],
            'adresse'         => $validated['adresse'],
            'price_per_day'   => $validated['price_per_day'],
            'capacite'        => $validated['capacite'],
            'superficie'      => $validated['superficie'] ?? null,
            'photos'          => $photos,
            'statut'          => 'disponible',
        ]);

        // Broadcast real-time updates to admin dashboard
        try {
            AdminBroadcastService::broadcastActivity([
                'id'            => 'space_created_'.$space->id,
                'type'          => 'info',
                'color'         => 'blue',
                'action'        => "Nouvel espace cr\u00e9\u00e9 : {$space->title}",
                'timestamp'     => $space->created_at->toIso8601String(),
                'relative_time' => 'il y a quelques secondes',
            ]);
            AdminBroadcastService::broadcastRecentItems();
        } catch (\Throwable) {
            // Non-blocking
        }

        return response()->json([
            'message' => 'Espace créé avec succès.',
            'data'    => $space,
        ], 201);
    }

    /**
     * POST /organizer/spaces/upload-photo
     * Upload a single photo and return URL
     */
    public function uploadPhoto(Request $request)
    {
        // Ensure the user has an organisateur record (auto-provisions if needed)
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // 5MB max
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('spaces', 'public');

            $baseUrl = rtrim(str_replace('/api', '', config('app.url', 'http://127.0.0.1:8000')), '/');
            $fullUrl  = "{$baseUrl}/storage/{$path}";

            return response()->json([
                'url'  => $fullUrl,
                'path' => $path,
            ]);
        }

        return response()->json(['message' => 'No photo uploaded'], 400);
    }

    /**
     * PUT /organizer/spaces/{id}
     * Update space
     */
    public function update(Request $request, $id)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $space = Space::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $space) {
            return response()->json(['message' => 'Espace introuvable ou non autorisé.'], 404);
        }

        $validated = $request->validate([
            'title'         => 'sometimes|required|string|max:255',
            'description'   => 'nullable|string',
            'type'          => 'sometimes|required|string|max:100',
            'city'          => 'sometimes|required|string|max:100',
            'adresse'       => 'sometimes|required|string|max:255',
            'price_per_day' => 'sometimes|required|numeric|min:0',
            'capacite'      => 'sometimes|required|integer|min:1',
            'superficie'    => 'nullable|numeric|min:0',
            'photos'        => 'nullable|array',
            'photos.*'      => 'string',
            'statut'        => 'sometimes|in:disponible,occupe,maintenance',
        ]);

        if (isset($validated['photos'])) {
            $validated['photos'] = json_encode($validated['photos']);
        }

        $space->update($validated);

        return response()->json([
            'message' => 'Espace mis à jour avec succès.',
            'data'    => $space,
        ]);
    }

    /**
     * DELETE /organizer/spaces/{id}
     * Delete space (block if active reservations exist)
     */
    public function destroy(Request $request, $id)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $space = Space::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $space) {
            return response()->json(['message' => 'Espace introuvable ou non autorisé.'], 404);
        }

        // Check for active reservations
        $activeReservations = ReservationEspace::where('space_id', $id)
            ->whereIn('statut', ['confirme', 'en_attente'])
            ->where('date_fin', '>=', now())
            ->count();

        if ($activeReservations > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer cet espace car il a des réservations actives.',
            ], 422);
        }

        $space->delete();

        return response()->json([
            'message' => 'Espace supprimé avec succès.',
        ]);
    }

    /**
     * POST /organizer/spaces/{id}/amenities
     * Add amenity to space
     */
    public function addAmenity(Request $request, $id)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $space = Space::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $space) {
            return response()->json(['message' => 'Espace introuvable ou non autorisé.'], 404);
        }

        $validated = $request->validate([
            'icon'  => 'required|string|max:50',
            'label' => 'required|string|max:100',
            'value' => 'nullable|string|max:255',
        ]);

        $amenity = Amenity::create([
            'space_id' => $space->id,
            'icon'     => $validated['icon'],
            'label'    => $validated['label'],
            'value'    => $validated['value'] ?? null,
        ]);

        return response()->json([
            'message' => 'Équipement ajouté avec succès.',
            'data'    => $amenity,
        ], 201);
    }

    /**
     * DELETE /organizer/spaces/{id}/amenities/{amenityId}
     * Remove amenity from space
     */
    public function removeAmenity(Request $request, $id, $amenityId)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $space = Space::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $space) {
            return response()->json(['message' => 'Espace introuvable ou non autorisé.'], 404);
        }

        $amenity = Amenity::where('id', $amenityId)
            ->where('space_id', $space->id)
            ->first();

        if (! $amenity) {
            return response()->json(['message' => 'Équipement introuvable.'], 404);
        }

        $amenity->delete();

        return response()->json([
            'message' => 'Équipement supprimé avec succès.',
        ]);
    }

    /**
     * GET /organizer/spaces/{id}/amenities
     * Get all amenities for a space
     */
    public function getAmenities(Request $request, $id)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $space = Space::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $space) {
            return response()->json(['message' => 'Espace introuvable ou non autorisé.'], 404);
        }

        $amenities = Amenity::where('space_id', $space->id)->get();

        return response()->json([
            'data' => $amenities,
        ]);
    }
}
