<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Evenement;
use App\Models\Review;
use App\Models\ReservationTicket;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($id)
    {
        $reviews = Review::where('evenement_id', $id)
            ->with('user:id,name,avatar')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($reviews);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $id)
    {
        $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        
        // Ensure event exists
        $event = Evenement::findOrFail($id);

        // Check if user has a confirmed reservation for this event
        $hasAttended = ReservationTicket::where('evenement_id', $id)
            ->where('user_id', $user->id)
            ->whereIn('statut', ['confirme', 'paye', 'termine', 'valide'])
            ->exists();

        if (!$hasAttended) {
            return response()->json([
                'message' => 'Vous ne pouvez laisser un avis que si vous avez assisté à cet événement.'
            ], 403);
        }

        // Check if user already left a review
        $existingReview = Review::where('evenement_id', $id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingReview) {
            return response()->json([
                'message' => 'Vous avez déjà laissé un avis pour cet événement.'
            ], 400);
        }

        $review = Review::create([
            'user_id'      => $user->id,
            'evenement_id' => $id,
            'rating'       => $request->rating,
            'comment'      => $request->comment,
        ]);

        return response()->json([
            'message' => 'Avis ajouté avec succès.',
            'review'  => $review->load('user:id,name,avatar')
        ], 201);
    }

    /**
     * Check if the authenticated user can review this event.
     */
    public function canReview(Request $request, $id)
    {
        $user = $request->user();

        // 1. Check if user already reviewed
        $hasReviewed = Review::where('evenement_id', $id)
            ->where('user_id', $user->id)
            ->exists();

        if ($hasReviewed) {
            return response()->json(['can_review' => false, 'reason' => 'already_reviewed']);
        }

        // 2. Check if user has a confirmed reservation
        $hasAttended = ReservationTicket::where('evenement_id', $id)
            ->where('user_id', $user->id)
            ->whereIn('statut', ['confirme', 'paye', 'termine', 'valide'])
            ->exists();

        return response()->json(['can_review' => $hasAttended]);
    }
}
