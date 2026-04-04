<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Space extends Model
{
    protected $table = 'espaces';

    protected $fillable = [
        'organisateur_id',
        'title',
        'description',
        'type',
        'capacite',
        'superficie',
        'adresse',
        'city',
        'price_per_day',
        'statut',
        'photos',
    ];

    public function amenities()
    {
        return $this->hasMany(Amenity::class, 'space_id');
    }

    public function reservations()
    {
        return $this->hasMany(ReservationEspace::class, 'space_id');
    }

    public function organisateur()
    {
        return $this->belongsTo(\App\Models\Organisateur::class, 'organisateur_id', 'user_id');
    }
}
