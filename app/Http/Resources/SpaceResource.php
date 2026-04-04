<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpaceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $photos = is_string($this->photos) ? json_decode($this->photos, true) : $this->photos;

        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'type'          => 'Espace',
            'lat'           => $this->latitude ? (float) $this->latitude : null,
            'lng'           => $this->longitude ? (float) $this->longitude : null,
            'address'       => $this->adresse,
            'city'          => $this->city,
            'price_per_day' => $this->price_per_day,
            'type'          => $this->type,
            'capacite'      => $this->capacite,
            'description'   => $this->description,
            'photos'        => $photos,
            'cover_image'   => is_array($photos) && count($photos) > 0 ? $photos[0] : null,
            'amenities'     => $this->amenities->map(function ($amenity) {
                return [
                    'icon'  => $amenity->icon,
                    'label' => $amenity->label,
                    'value' => $amenity->value,
                ];
            }),
        ];
    }
}
