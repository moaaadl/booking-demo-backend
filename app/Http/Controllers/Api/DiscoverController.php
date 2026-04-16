<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiscoverResource;
use App\Models\Evenement;
use Illuminate\Http\Request;

class DiscoverController extends Controller
{
    /**
     * GET /api/discover?type=all|event|space|studio|conference
     *
     * Unified discovery endpoint that returns events filtered by category type.
     */
    public function index(Request $request)
    {
        $request->validate([
            'type' => 'sometimes|string|in:all,event,space,studio,conference',
        ]);

        $type = $request->input('type', 'all');

        $query = Evenement::with(['categorie', 'organisateur'])
            ->whereIn('statut', ['publie', 'en_cours']);

        // Filter by category slug if type is not "all"
        if ($type !== 'all') {
            $query->whereHas('categorie', function ($q) use ($type) {
                $q->where('slug', $type);
            });
        }

        // Optional: city filter
        if ($request->filled('city')) {
            $query->where('ville', 'like', '%'.$request->input('city').'%');
        }

        // Optional: date filter
        if ($request->filled('date')) {
            $query->whereDate('date_debut', $request->input('date'));
        }

        // Optional: search by title
        if ($request->filled('search')) {
            $query->where('titre', 'like', '%'.$request->input('search').'%');
        }

        // Order by newest first
        $query->orderBy('date_debut', 'desc');

        $perPage = $request->input('per_page', 15);
        $events = $query->paginate($perPage);

        return DiscoverResource::collection($events);
    }
}
