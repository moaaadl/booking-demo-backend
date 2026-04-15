<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'reservation_id',
        'numero',
        'statut',
        'image_path_qr_code',
    ];

    public function reservation()
    {
        return $this->belongsTo(ReservationTicket::class, 'reservation_id');
    }
}
