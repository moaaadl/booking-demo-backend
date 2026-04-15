<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationTicket extends Model
{
    protected $fillable = [
        'user_id',
        'evenement_id',
        'reference',
        'nb_tickets',
        'montant_total',
        'statut',
        'qr_code',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evenement()
    {
        return $this->belongsTo(Evenement::class, 'evenement_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'reservation_id');
    }

    public function paiement()
    {
        return $this->hasOne(PaiementEvenement::class, 'reservation_id');
    }
}
