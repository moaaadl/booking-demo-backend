<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->titre,
            'category'        => $this->categorie ? $this->categorie->nom : null,
            'date'            => \Carbon\Carbon::parse($this->date_debut)->format('Y-m-d'),
            'time'            => \Carbon\Carbon::parse($this->date_debut)->format('H:i'),
            'venue'           => $this->lieu,
            'address'         => $this->adresse ?? $this->ville,
            'city'            => $this->ville,
            'lat'             => $this->latitude ? (float) $this->latitude : null,
            'lng'             => $this->longitude ? (float) $this->longitude : null,
            'remaining_seats' => $this->capacite - $this->reservationTickets()->where('statut', '!=', 'annule')->sum('nb_tickets'),
            'price'           => $this->prix,
            'description'     => $this->description,
            'status'          => $this->statut,
            'organizer'       => $this->organisateur ? $this->organisateur->name : null,
            'cover_image'     => $this->image,
            'review_count'    => $this->reviews_count ?? 0,
            'avg_rating'      => $this->reviews_avg_rating ? round($this->reviews_avg_rating, 1) : 0,
        ];
    }
}
