<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesOrganisateur;
use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OrganizerCheckInController extends Controller
{
    use ResolvesOrganisateur;
    /**
     * Return the organizer's upcoming / active events for the event selector.
     */
    public function events(Request $request)
    {
        $organisateur = $this->getOrganisateur($request);

        if (! $organisateur) {
            return response()->json([]);
        }

        $events = Evenement::where('organisateur_id', $organisateur->user_id)
            ->whereIn('statut', ['planifie', 'en_cours', 'publie'])
            ->orderBy('date_debut', 'asc')
            ->get(['id', 'titre', 'lieu', 'ville', 'date_debut']);

        return response()->json($events->map(fn ($e) => [
            'id' => $e->id,
            'titre' => $e->titre,
            'lieu' => trim(($e->lieu ?? '').', '.($e->ville ?? ''), ', '),
            'date' => Carbon::parse($e->date_debut)->format('d/m/Y'),
        ]));
    }

    /**
     * Quick check-in stats for a given event: total reservations vs confirmed.
     */
    public function stats(Request $request)
    {
        $request->validate(['evenement_id' => 'required|exists:evenements,id']);

        $organisateur = $this->getOrganisateur($request);
        if (! $organisateur) {
            return response()->json(['checked' => 0, 'total' => 0]);
        }

        $event = Evenement::where('id', $request->evenement_id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $event) {
            return response()->json(['checked' => 0, 'total' => 0]);
        }

        $total = ReservationTicket::where('evenement_id', $event->id)->where('statut', '!=', 'annule')->count();
        $checked = ReservationTicket::where('evenement_id', $event->id)->where('statut', 'confirme')->count();

        return response()->json(['checked' => $checked, 'total' => $total]);
    }

    /**
     * Look up a reservation by reference and return its info without checking in.
     * Used to preview what will be checked in before confirming.
     */
    public function lookup(Request $request)
    {
        $request->validate([
            'reference' => 'required|string',
            'evenement_id' => 'required|exists:evenements,id',
        ]);

        $organisateur = $this->getOrganisateur($request);
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        // Ensure the event belongs to this organizer
        $event = Evenement::where('id', $request->evenement_id)
            ->where('organisateur_id', $organisateur->user_id)
            ->first();

        if (! $event) {
            return response()->json(['message' => 'Événement introuvable ou non autorisé.'], 403);
        }

        $reservation = ReservationTicket::with('user')
            ->where('reference', strtoupper(trim($request->reference)))
            ->where('evenement_id', $event->id)
            ->first();

        if (! $reservation) {
            return response()->json(['message' => 'Référence introuvable pour cet événement.'], 404);
        }

        if ($reservation->statut === 'annule') {
            return response()->json(['message' => 'Cette réservation a été annulée.'], 422);
        }

        return response()->json([
            'id' => $reservation->id,
            'reference' => $reservation->reference,
            'buyer' => $reservation->user?->name ?? 'Inconnu',
            'nb_tickets' => $reservation->nb_tickets,
            'statut' => $reservation->statut,
            'checked_in' => $reservation->statut === 'confirme',
        ]);
    }

    /**
     * Mark a reservation as checked in.
     */
    public function checkIn(Request $request)
    {
        $request->validate([
            'reservation_id' => 'required|exists:reservation_tickets,id',
        ]);

        $organisateur = $this->getOrganisateur($request);
        if (! $organisateur) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $reservation = ReservationTicket::with(['evenement', 'tickets'])
            ->where('id', $request->reservation_id)
            ->whereHas('evenement', fn ($q) => $q->where('organisateur_id', $organisateur->user_id))
            ->first();

        if (! $reservation) {
            return response()->json(['message' => 'Réservation introuvable.'], 404);
        }

        if ($reservation->statut === 'annule') {
            return response()->json(['message' => 'Cette réservation est annulée.'], 422);
        }

        if ($reservation->statut === 'confirme') {
            return response()->json(['message' => 'Déjà enregistré.', 'already_checked_in' => true], 200);
        }

        // Mark reservation confirmed and all individual tickets as used
        $reservation->update(['statut' => 'confirme']);
        $reservation->tickets()->update(['statut' => 'utilise']);

        return response()->json([
            'message' => 'Enregistrement réussi.',
            'reference' => $reservation->reference,
            'buyer' => $reservation->user?->name ?? 'Inconnu',
            'nb_tickets' => $reservation->nb_tickets,
        ]);
    }
}
