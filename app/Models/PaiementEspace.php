<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaiementEspace extends Model
{
    protected $table = 'paiements_espace';

    protected $fillable = [
        'reservation_espace_id',
        'reference_transaction',
        'montant',
        'methode',
        'statut',
        'stripe_payment_intent_id',
    ];

    public function reservationEspace()
    {
        return $this->belongsTo(ReservationEspace::class, 'reservation_espace_id');
    }
}
