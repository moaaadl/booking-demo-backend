<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationEspace extends Model
{
    protected $table = 'reservation_espaces';

    protected $fillable = [
        'user_id',
        'espace_id',
        'reference',
        'date_debut',
        'date_fin',
        'heure_debut',
        'heure_fin',
        'montant_total',
        'statut',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function espace()
    {
        return $this->belongsTo(Space::class, 'espace_id');
    }

    public function paiement()
    {
        return $this->hasOne(PaiementEspace::class, 'reservation_espace_id');
    }
}
