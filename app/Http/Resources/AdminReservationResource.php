<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Paiement method badge
        $paymentMethod = $this->paiement ? strtoupper($this->paiement->methode ?? 'N/A') : 'N/A';

        // Avatar path
        $avatar = null;
        if ($this->user && $this->user->avatar) {
            $avatar = str_starts_with($this->user->avatar, 'http')
                ? $this->user->avatar
                : asset('storage/'.$this->user->avatar);
        }

        // Evenement title
        $evenementTitle = $this->evenement
            ? $this->evenement->titre
            : 'Événement inconnu';

        return [
            'id' => $this->id,
            'reference' => '#EV-'.str_pad($this->id, 4, '0', STR_PAD_LEFT),
            'client_name' => $this->user ? $this->user->name : 'Utilisateur inconnu',
            'client_email' => $this->user ? $this->user->email : '',
            'client_avatar' => $avatar,
            'evenement' => $evenementTitle,
            'billets_count' => $this->nb_tickets,
            'total_eur' => $this->montant_total,
            'paiement_badge' => $paymentMethod,
            'statut' => $this->statut, // 'confirme', 'en_attente', 'annule'
            'date' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
        ];
    }
}
