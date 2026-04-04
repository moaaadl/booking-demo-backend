<?php

namespace App\Http\Controllers;

use App\Models\Evenement;
use Illuminate\Http\Request;
use App\Http\Resources\EventResource;

class EvenementController extends Controller
{
    /**
     * Display a listing of the events with filters.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        // Eager load the category and organizer
        $query = Evenement::with(['categorie', 'organisateur'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        // 1. Category filter (Support both ID and category slug e.g. "musique")
        if ($request->has('category')) {
            $query->whereHas('categorie', function ($q) use ($request) {
                $q->where('slug', $request->input('category'))
                  ->orWhere('id', $request->input('category'));
            });
        } elseif ($request->has('categorie_id')) {
            $query->where('categorie_id', $request->input('categorie_id'));
        }

        // 2. City filter
        if ($request->has('city')) {
            $query->where('ville', 'like', '%' . $request->input('city') . '%');
        } elseif ($request->has('ville')) {
            $query->where('ville', 'like', '%' . $request->input('ville') . '%');
        }

        // 3. Date filter
        if ($request->has('date')) {
            $query->whereDate('date_debut', $request->input('date'));
        }

        // 4. Search by title or city
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('titre', 'like', "%{$search}%")
                  ->orWhere('ville', 'like', "%{$search}%")
                  ->orWhere('lieu', 'like', "%{$search}%");
            });
        }

        // Fetch paginated events
        // The default pagination limit is set to 15, but you can adjust it if needed
        $perPage = $request->input('per_page', 15);
        $events = $query->paginate($perPage);

        return EventResource::collection($events);
    }

    /**
     * Display the specified event.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $event = Evenement::with(['categorie', 'organisateur'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->findOrFail($id);

        return new EventResource($event);
    }
}
