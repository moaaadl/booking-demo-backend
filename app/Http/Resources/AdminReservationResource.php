<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->whenLoaded('user');
        $evenement = $this->whenLoaded('evenement');
        $paiement = $this->whenLoaded('paiement');

        // Status label + color mapping
        $statusMap = [
            'confirme'   => ['label' => 'Confirmée',  'color' => '#10B981'],
            'en_attente' => ['label' => 'En attente', 'color' => '#F59E0B'],
            'annule'     => ['label' => 'Annulée',    'color' => '#EF4444'],
        ];

        $statusInfo = $statusMap[$this->statut] ?? ['label' => ucfirst($this->statut), 'color' => '#9CA3AF'];

        // Payment method badge
        $methode = null;
        if ($paiement) {
            $methode = strtoupper($paiement->methode ?? '');
        }

        // Client avatar — use photo if available, otherwise generate initials
        $avatar = null;
        if ($user) {
            if (!empty($user->photo)) {
                $avatar = str_starts_with($user->photo, 'http')
                    ? $user->photo
                    : asset('storage/' . $user->photo);
            }
        }

        return [
            'id'               => $this->id,
            'reference'        => $this->reference,
            'client'           => $user ? [
                'id'     => $user->id,
                'name'   => $user->name ?? 'Inconnu',
                'email'  => $user->email ?? '',
                'avatar' => $avatar,
            ] : null,
            'evenement'        => $evenement ? $evenement->titre : null,
            'evenement_id'     => $this->evenement_id,
            'nb_tickets'       => (int) $this->nb_tickets,
            'montant_total'    => (float) $this->montant_total,
            'methode_paiement' => $methode,
            'statut'           => $this->statut,
            'status_label'     => $statusInfo['label'],
            'status_color'     => $statusInfo['color'],
            'date'             => $this->created_at ? Carbon::parse($this->created_at)->translatedFormat('d M Y') : null,
            'created_at'       => $this->created_at?->toISOString(),
        ];
    }
}
