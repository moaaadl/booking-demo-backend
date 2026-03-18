<?php

namespace App\Policies;

use App\Models\Evenement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EvenementPolicy
{
    /**
     * Perform pre-authorization checks. Admin can do anything!
     */
    public function before(User $user, string $ability): bool|null
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null; // Fall through to standard policy checks
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {
        return true; // Everyone can see a list of events
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Evenement $evenement): bool
    {
        return true; // Everyone can see an event's details
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Must be an organisateur
        return $user->isOrganisateur();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Evenement $evenement): bool
    {
        // The event's organisateur_id is mapped to the user_id (1-to-1)
        return $user->isOrganisateur() && $user->id === $evenement->organisateur_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Evenement $evenement): bool
    {
        return $user->isOrganisateur() && $user->id === $evenement->organisateur_id;
    }

    public function restore(User $user, Evenement $evenement): bool
    {
        return false;
    }

    public function forceDelete(User $user, Evenement $evenement): bool
    {
        return false;
    }
}
