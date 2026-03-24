<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ReservationTicket;
use App\Http\Resources\ReservationResource;

class UserReservationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Fetch user's ticket reservations
        $reservations = ReservationTicket::with(['evenement'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate stats (considering only valid/paid or pending reservations, not cancelled)
        $total = $reservations->count();
        $amount_spent = $reservations->whereNotIn('statut', ['annule', 'cancelled'])->sum('montant_total');
        $tickets_count = $reservations->whereNotIn('statut', ['annule', 'cancelled'])->sum('nb_tickets');

        return response()->json([
            'stats' => [
                'total_reservations' => $total,
                'total_amount_mad' => $amount_spent,
                'total_tickets' => $tickets_count,
            ],
            'data' => ReservationResource::collection($reservations)
        ]);
    }
}
