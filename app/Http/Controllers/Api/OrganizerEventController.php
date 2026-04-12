<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizerEventResource;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use Illuminate\Http\Request;

class OrganizerEventController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $organisateur = $user->organisateur;

        if (! $organisateur) {
            return response()->json([
                'data' => [],
                'meta' => [],
                'stats' => [
                    'scheduled_events' => 0,
                    'projected_revenue' => 0,
                    'tickets_sold_quarter' => 0,
                ],
            ]);
        }

        $query = Evenement::where('organisateur_id', $organisateur->user_id)
            ->withSum(['reservationTickets as tickets_sold' => function ($q) {
                $q->where('statut', '!=', 'annule');
            }], 'nb_tickets')
            ->withSum(['reservationTickets as revenue' => function ($q) {
                $q->where('statut', '!=', 'annule');
            }], 'montant_total');

        $statusType = $request->query('status', 'all');

        if ($statusType === 'active') {
            $query->where('statut', 'en_cours');
        } elseif ($statusType === 'draft') {
            $query->where('statut', 'planifie');
        } elseif ($statusType === 'archived') {
            $query->where('statut', 'termine');
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('titre', 'like', "%{$search}%")
                    ->orWhere('ville', 'like', "%{$search}%")
                    ->orWhere('lieu', 'like', "%{$search}%");
            });
        }

        $events = $query->orderBy('created_at', 'desc')->paginate(10);

        $orgEventIds = Evenement::where('organisateur_id', $organisateur->user_id)->pluck('id');

        $scheduled_events = Evenement::where('organisateur_id', $organisateur->user_id)
            ->whereIn('statut', ['planifie', 'en_cours'])
            ->count();

        $projected_revenue = ReservationTicket::whereIn('evenement_id', $orgEventIds)
            ->where('statut', '!=', 'annule')
            ->sum('montant_total');

        $quarterStart = now()->startOfQuarter();
        $tickets_sold_quarter = ReservationTicket::whereIn('evenement_id', $orgEventIds)
            ->where('statut', '!=', 'annule')
            ->where('created_at', '>=', $quarterStart)
            ->sum('nb_tickets');

        return OrganizerEventResource::collection($events)->additional([
            'stats' => [
                'scheduled_events' => $scheduled_events,
                'projected_revenue' => (float) $projected_revenue,
                'tickets_sold_quarter' => (int) $tickets_sold_quarter,
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $organisateur = $request->user()->organisateur ?? $request->user()->organisateur()->first();
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $event = Evenement::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $event) {
            return response()->json(['message' => 'Événement introuvable ou non autorisé.'], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'capacity' => 'nullable|integer|min:1',
            'location' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'price' => 'nullable|numeric|min:0',
        ]);

        $event->update([
            'titre' => $validated['title'],
            'description' => $validated['description'] ?? $event->description,
            'image' => $validated['cover_image'] ?? $event->image,
            'categorie_id' => $validated['category_id'] ?? $event->categorie_id,
            'date_debut' => $validated['date_start'] ?? $event->date_debut,
            'date_fin' => $validated['date_end'] ?? $event->date_fin,
            'lieu' => $validated['location'] ?? $event->lieu,
            'ville' => $validated['city'] ?? $event->ville,
            'adresse' => $validated['address'] ?? $event->adresse,
            'capacite' => $validated['capacity'] ?? $event->capacite,
            'prix' => $validated['price'] ?? $event->prix,
        ]);

        return response()->json(['message' => 'Événement mis à jour avec succès.', 'event' => $event]);
    }

    public function destroy(Request $request, $id)
    {
        $organisateur = $request->user()->organisateur;
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $event = Evenement::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $event) {
            return response()->json(['message' => 'Événement introuvable ou non autorisé.'], 404);
        }

        // Hard delete / soft delete logic.
        $event->delete();

        return response()->json(['message' => 'Événement supprimé avec succès.']);
    }

    public function archive(Request $request, $id)
    {
        $organisateur = $request->user()->organisateur;
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $event = Evenement::where('id', $id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $event) {
            return response()->json(['message' => 'Événement introuvable ou non autorisé.'], 404);
        }

        $event->update(['statut' => 'termine']); // 'termine' acts as archived in your data model

        return response()->json(['message' => 'Événement archivé avec succès.', 'event' => $event]);
    }

    public function uploadImage(Request $request)
    {
        $organisateur = $request->user()->organisateur ?? $request->user()->organisateur()->first();
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('events/covers', 'public');

            return response()->json([
                'url' => asset('storage/'.$path),
            ]);
        }

        return response()->json(['message' => 'Image upload failed.'], 400);
    }

    public function store(Request $request)
    {
        $organisateur = $request->user()->organisateur ?? $request->user()->organisateur()->first();
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|url', // because we upload and get back URL
            'category_id' => 'nullable|exists:categories,id',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'capacity' => 'nullable|integer|min:1',
            'location' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'price' => 'nullable|numeric|min:0',
        ]);

        $event = Evenement::create([
            'organisateur_id' => $organisateur->user_id,
            'categorie_id' => $validated['category_id'] ?? 1, // Defaulting if multi-step validation isn't strict
            'titre' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'image' => $validated['cover_image'] ?? null,
            'date_debut' => $validated['date_start'] ?? now(),
            'date_fin' => $validated['date_end'] ?? now()->addDays(1),
            'lieu' => $validated['location'] ?? 'À définir',
            'ville' => $validated['city'] ?? 'À définir',
            'adresse' => $validated['address'] ?? null,
            'capacite' => $validated['capacity'] ?? 100,
            'prix' => $validated['price'] ?? 0,
            'statut' => 'planifie',
        ]);

        return response()->json([
            'message' => 'Événement créé avec succès.',
            'event' => $event,
        ]);
    }
}
