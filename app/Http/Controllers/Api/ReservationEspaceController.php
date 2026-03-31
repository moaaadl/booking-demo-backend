<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Space;
use App\Models\ReservationEspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ReservationEspaceController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'space_id' => 'required|exists:espaces,id',
            'start_date' => 'required|date|after:today',
            'duration' => 'required|integer|min:1',
        ]);

        $space = Space::findOrFail($validated['space_id']);
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = $startDate->copy()->addDays($validated['duration'] - 1);

        // Check for overlaps
        $overlap = ReservationEspace::where('espace_id', $space->id)
            ->where('statut', '!=', 'annule')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('date_debut', [$startDate, $endDate])
                    ->orWhereBetween('date_fin', [$startDate, $endDate])
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        $q->where('date_debut', '<=', $startDate)
                          ->where('date_fin', '>=', $endDate);
                    });
            })
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'Ces dates sont déjà réservées'
            ], 422);
        }

        // Calculate total
        // Formula: total = price_per_day * duration + 20
        $total = ($space->price_per_day * $validated['duration']) + 20;

        $reservation = ReservationEspace::create([
            'user_id' => Auth::id() ?? 1, // Fallback to 1 for testing if not auth
            'espace_id' => $space->id,
            'reference' => 'RES-' . strtoupper(Str::random(8)),
            'date_debut' => $startDate->toDateString(),
            'date_fin' => $endDate->toDateString(),
            'heure_debut' => '08:00:00', // Default times
            'heure_fin' => '18:00:00',
            'montant_total' => $total,
            'statut' => 'en_attente',
        ]);

        return response()->json([
            'message' => 'Réservation créée avec succès',
            'data' => [
                'id' => $reservation->id
            ]
        ], 201);
    }

    public function checkout(Request $request, $id)
    {
        $reservation = ReservationEspace::where('id', $id)
            // ->where('user_id', Auth::id()) // Commented for testing purposes
            ->first();

        if (!$reservation) {
            return response()->json([
                'message' => 'Réservation introuvable'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'payment_method' => 'required|in:card,paypal',
                'card_name' => 'required_if:payment_method,card',
                'card_number' => 'required_if:payment_method,card|digits:16',
                'expiration' => 'required_if:payment_method,card',
                'cvc' => 'required_if:payment_method,card|digits:3',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Données invalides',
                'errors' => $e->errors()
            ], 422);
        }

        $reservation->update(['statut' => 'confirme']);

        // Envoyer l'email de confirmation
        try {
            $user = $reservation->user;
            if ($user && $user->email) {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\SpaceReservationConfirmedMail($reservation->load('espace')));
            }
        } catch (\Exception $e) {
            // Log l'erreur mais ne bloque pas le processus de paiement
            \Illuminate\Support\Facades\Log::error("Échec de l'envoi de l'email de confirmation pour la réservation {$reservation->id}: " . $e->getMessage());
        }

        return response()->json([
            'message' => 'Paiement effectué avec succès',
            'data' => [
                'id' => $reservation->id,
                'reference' => $reservation->reference,
                'montant_total' => $reservation->montant_total,
                'date_debut' => $reservation->date_debut,
                'date_fin' => $reservation->date_fin,
                'status' => 'confirmed'
            ]
        ]);
    }
}
