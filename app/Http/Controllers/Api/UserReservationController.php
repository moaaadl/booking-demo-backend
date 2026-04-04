<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ReservationTicket;
use App\Http\Resources\ReservationResource;
use Carbon\Carbon;

class UserReservationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Fetch user's ticket reservations
        $reservations = ReservationTicket::with(['evenement', 'paiement'])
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

    public function nextEvent(Request $request)
    {
        $user = $request->user();

        $reservation = ReservationTicket::with('evenement')
            ->where('user_id', $user->id)
            ->where('statut', '!=', 'annule')
            ->whereHas('evenement', fn($q) => $q->where('date_debut', '>', now()))
            ->orderByRaw('(SELECT date_debut FROM evenements WHERE id = evenement_id) ASC')
            ->first();

        if (!$reservation || !$reservation->evenement) {
            return response()->json(null);
        }

        $event = $reservation->evenement;
        $base  = rtrim(str_replace('/api', '', config('app.url', 'http://127.0.0.1:8000')), '/');
        $image = $event->image
            ? (str_starts_with($event->image, 'http') ? $event->image : "{$base}/storage/{$event->image}")
            : null;

        $daysUntil = (int) Carbon::now()->diffInDays(Carbon::parse($event->date_debut), false);

        return response()->json([
            'event_id'   => $event->id,
            'title'      => $event->titre,
            'date'       => Carbon::parse($event->date_debut)->translatedFormat('d F Y'),
            'time'       => Carbon::parse($event->date_debut)->format('H:i'),
            'venue'      => $event->lieu,
            'city'       => $event->ville,
            'image'      => $image,
            'nb_tickets' => $reservation->nb_tickets,
            'reference'  => $reservation->reference,
            'days_until' => $daysUntil,
        ]);
    }
}
