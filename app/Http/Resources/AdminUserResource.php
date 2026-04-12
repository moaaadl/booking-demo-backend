<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API pour un utilisateur côté admin.
 *
 * Inclut le nombre de réservations, le statut de suspension,
 * et les informations de rôle formatées.
 */
class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Avatar — URL complète ou initiales via gravatar
        $avatar = null;
        if ($this->avatar) {
            $avatar = str_starts_with($this->avatar, 'http')
                ? $this->avatar
                : asset('storage/'.$this->avatar);
        }

        // Libellé du rôle
        $roleLabels = [
            'client' => 'CLIENT',
            'organisateur' => 'ORGANISATEUR',
            'admin' => 'ADMIN',
        ];

        // Total réservations (tickets + espaces)
        $reservationCount = ($this->reservation_tickets_count ?? 0)
                          + ($this->reservation_espaces_count ?? 0);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $avatar,
            'role' => $this->role,
            'role_label' => $roleLabels[$this->role] ?? strtoupper($this->role),
            'is_suspended' => (bool) $this->is_suspended,
            'reservation_count' => $reservationCount,
            'created_at' => $this->created_at?->toISOString(),
            'inscrit_le' => $this->created_at
                                        ? Carbon::parse($this->created_at)->translatedFormat('d M Y')
                                        : null,
        ];
    }
}
