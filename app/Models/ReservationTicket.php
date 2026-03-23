<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationTicket extends Model
{
    protected $guarded = [];

    public function evenement()
    {
        return $this->belongsTo(Evenement::class, 'evenement_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
