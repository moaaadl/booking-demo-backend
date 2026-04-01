<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Log;

class OrganizerProfileController extends Controller
{
    /**
     * Get organizer profile data and stats
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $organisateur = $user->organisateur;

        if (!$organisateur) {
            $organisateur = $user->organisateur()->create([
                'company' => null,
                'bio' => null,
                'verified' => false,
                'website' => null,
                'notification_preferences' => [
                    'new_reservations' => true,
                    'cancellations' => true,
                    'weekly_report' => false,
                    'product_updates' => false,
                ],
            ]);
        }

        // Calculate stats
        $eventsCount = $organisateur->evenements()->count();
        
        // Participants could be counted by reservations on those events
        $eventIds = $organisateur->evenements()->pluck('id');
        $participantsCount = \Illuminate\Support\Facades\DB::table('reservation_tickets')
            ->whereIn('evenement_id', $eventIds)
            ->where('statut', 'confirme')
            ->sum('nb_tickets');

        // Revenue (Revenus)
        $revenue = \Illuminate\Support\Facades\DB::table('paiements_evenement')
            ->whereIn('reservation_id', function($query) use ($eventIds) {
                $query->select('id')
                      ->from('reservation_tickets')
                      ->whereIn('evenement_id', $eventIds);
            })
            ->where('statut', 'paye')
            ->sum('montant');

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar,
                ],
                'organizer' => [
                    'company' => $organisateur->company,
                    'bio' => $organisateur->bio,
                    'verified' => $organisateur->verified,
                    'website' => $organisateur->website,
                    'notification_preferences' => $organisateur->notification_preferences ?? [
                        'new_reservations' => true,
                        'cancellations' => true,
                        'weekly_report' => false,
                        'product_updates' => false,
                    ],
                ],
                'stats' => [
                    'events' => $eventsCount,
                    'participants' => $participantsCount,
                    'revenue' => $revenue,
                ]
            ]
        ]);
    }

    /**
     * Update organizer personal and notification info
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $request->user()->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'website' => ['nullable', 'string', 'url', 'max:255'],
            'bio' => ['nullable', 'string'],
            'notification_preferences' => ['nullable', 'array']
        ]);

        $user = $request->user();
        
        // Update User info
        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        // Update Organizer info
        if (!$user->organisateur) {
            $user->organisateur()->create([
                'bio' => $request->bio,
                'website' => $request->website,
                'notification_preferences' => $request->notification_preferences,
                'verified' => false,
            ]);
        } else {
            $user->organisateur->update([
                'bio' => $request->bio,
                'website' => $request->website,
                'notification_preferences' => $request->notification_preferences,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile mis à jour avec succès.',
        ]);
    }

    /**
     * Update organizer password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès.',
        ]);
    }
}
