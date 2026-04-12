<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminSpaceReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $paymentMethod = $this->paiement ? strtoupper($this->paiement->methode ?? 'N/A') : 'N/A';

        $avatar = null;
        if ($this->user && $this->user->avatar) {
            $avatar = str_starts_with($this->user->avatar, 'http')
                ? $this->user->avatar
                : asset('storage/'.$this->user->avatar);
        }

        $spaceTitle = $this->espace?->title ?? 'Espace inconnu';

        return [
            'id' => $this->id,
            'reference' => $this->reference ?? '#SP-'.str_pad($this->id, 4, '0', STR_PAD_LEFT),
            'client_name' => $this->user?->name ?? 'Utilisateur inconnu',
            'client_email' => $this->user?->email ?? '',
            'client_avatar' => $avatar,
            'espace' => $spaceTitle,
            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,
            'heure_debut' => $this->heure_debut,
            'heure_fin' => $this->heure_fin,
            'duration_days' => $this->date_debut && $this->date_fin
                ? Carbon::parse($this->date_debut)->diffInDays(Carbon::parse($this->date_fin)) + 1
                : null,
            'total_mad' => $this->montant_total,
            'paiement_badge' => $paymentMethod,
            'statut' => $this->statut,
            'date' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
