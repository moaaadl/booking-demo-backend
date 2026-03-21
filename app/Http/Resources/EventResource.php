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
            'id'          => $this->id,
            'title'       => $this->titre,
            'category'    => $this->categorie ? $this->categorie->nom : null,
            'date'        => $this->date_debut,
            'city'        => $this->ville,
            'price'       => $this->prix,
            'cover_image' => $this->image,
        ];
    }
}
