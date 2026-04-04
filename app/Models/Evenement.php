<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evenement extends Model
{
    protected $fillable = [
        'organisateur_id',
        'categorie_id',
        'titre',
        'description',
        'image',
        'date_debut',
        'date_fin',
        'lieu',
        'ville',
        'adresse',
        'latitude',
        'longitude',
        'capacite',
        'prix',
        'statut'
    ];

    /**
     * Get the category that owns the event.
     */
    public function categorie()
    {
        return $this->belongsTo(\App\Models\Categorie::class, 'categorie_id');
    }

    /**
     * Get the organizer (User) that owns the event.
     */
    public function organisateur()
    {
        return $this->belongsTo(\App\Models\User::class, 'organisateur_id');
    }

    public function reservationTickets()
    {
        return $this->hasMany(ReservationTicket::class, 'evenement_id');
    }

    /**
     * Get the reviews for the event.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class, 'evenement_id');
    }
}
