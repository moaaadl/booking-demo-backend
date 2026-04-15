<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Organisateur;
use Illuminate\Http\Request;

trait ResolvesOrganisateur
{
    /**
     * Return the Organisateur record for the authenticated user,
     * creating it on-the-fly if it doesn't exist yet.
     * Returns null only if the user is not authenticated.
     */
    protected function getOrganisateur(Request $request): ?Organisateur
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        // Load from relationship cache first
        $organisateur = $user->organisateur;

        if (! $organisateur) {
            // Auto-provision the organisateurs row for users who have the
            // organisateur role but no corresponding row (e.g. promoted via admin).
            $organisateur = $user->organisateur()->create([
                'company'  => $user->name . "'s Organization",
                'verified' => false,
            ]);
        }

        return $organisateur;
    }
}
