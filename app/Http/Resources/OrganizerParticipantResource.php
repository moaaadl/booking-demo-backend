<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class OrganizerParticipantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $statusLabel = 'EN ATTENTE';
        $statusColor = '#F59E0B'; // Orange
        
        if ($this->statut === 'confirme') {
            $statusLabel = 'CONFIRMÉ';
            $statusColor = '#10B981'; // Green
        } elseif ($this->statut === 'annule') {
            $statusLabel = 'ANNULÉ';
            $statusColor = '#EF4444'; // Red
        }

        return [
            'id' => $this->id,
            'name' => $this->user ? $this->user->name : 'Utilisateur inconnu',
            'email' => $this->user ? $this->user->email : 'N/A',
            'reference' => $this->reference ?: '#EV-' . str_pad($this->id, 4, '0', STR_PAD_LEFT),
            'tickets_count' => $this->nb_tickets,
            'date' => Carbon::parse($this->created_at)->translatedFormat('d M Y, H:i'),
            'status' => $this->statut,
            'status_label' => $statusLabel,
            'status_color' => $statusColor,
            'event_name' => $this->evenement ? $this->evenement->titre : 'Événement supprimé'
        ];
    }
}
