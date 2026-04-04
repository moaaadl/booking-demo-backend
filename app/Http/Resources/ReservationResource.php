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
            'paye'      => 'Confirmées',
            'confirme'  => 'Confirmées',
            'valide'    => 'Confirmées',
            'termine'   => 'Confirmées',
            'pending'   => 'En attente',
            'en_attente'=> 'En attente',
            'planifie'  => 'En attente',
            'en_cours'  => 'En attente',
            'annule'    => 'Annulées',
            'cancelled' => 'Annulées',
        ];

        // Payment status from the related paiement record
        $paiement = $this->whenLoaded('paiement', $this->paiement);
        $paymentStatut = $paiement ? $paiement->statut : $this->statut;

        return [
            'id'             => $this->id,
            'evenement_id'   => $this->evenement_id,
            'event_title'    => $this->evenement ? $this->evenement->titre : null,
            'event_image'    => $this->evenement ? $this->evenement->image : null,
            'date'           => $dateDebut ? $dateDebut->format('Y-m-d') : null,
            'time'           => $dateDebut ? $dateDebut->format('H:i') : null,
            'venue'          => $this->evenement ? $this->evenement->lieu : null,
            'tickets'        => $this->nb_tickets,
            'total_price'    => $this->montant_total,
            'statut'         => $this->statut,
            'status'         => $statusMap[$this->statut] ?? 'Confirmées',
            'payment_status' => $paymentStatut,
            'reference'      => $this->reference,
        ];
    }
}
