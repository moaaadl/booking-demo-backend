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
        return [
            'title'         => $this->title,
            'lat'           => $this->latitude ? (float) $this->latitude : null,
            'lng'           => $this->longitude ? (float) $this->longitude : null,
            'address'       => $this->adresse,
            'city'          => $this->city,
            'price_per_day' => $this->price_per_day,
            'description'   => $this->description,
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
