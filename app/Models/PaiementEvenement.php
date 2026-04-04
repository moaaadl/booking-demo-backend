<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaiementEvenement extends Model
{
    protected $table = 'paiements_evenement';

    protected $fillable = [
        'reservation_id',
        'montant',
        'methode',
        'statut',
        'stripe_payment_intent_id',
    ];

    public function reservation()
    {
        return $this->belongsTo(ReservationTicket::class, 'reservation_id');
    }
}
