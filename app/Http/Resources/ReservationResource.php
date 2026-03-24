<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class ReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $dateDebut = $this->evenement ? Carbon::parse($this->evenement->date_debut) : null;
        
        $statusMap = [
            'paye' => 'Confirmées',
            'confirme' => 'Confirmées',
            'valide' => 'Confirmées',
            'termine' => 'Confirmées',
            'pending' => 'En attente',
            'en_attente' => 'En attente',
            'planifie' => 'En attente',
            'en_cours' => 'En attente',
            'annule' => 'Annulées',
            'cancelled' => 'Annulées',
        ];

        return [
            'id' => $this->id,
            'event_title' => $this->evenement ? $this->evenement->titre : null,
            'date' => $dateDebut ? $dateDebut->format('Y-m-d') : null,
            'time' => $dateDebut ? $dateDebut->format('H:i') : null,
            'venue' => $this->evenement ? $this->evenement->lieu : null,
            'tickets' => $this->nb_tickets,
            'total_price' => $this->montant_total,
            'status' => $statusMap[$this->statut] ?? 'Confirmées',
        ];
    }
}
