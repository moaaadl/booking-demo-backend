<?php

namespace App\Models;

use App\Events\NewNotification;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'titre',
        'message',
        'type',
        'lu',
    ];

    protected $casts = [
        'lu' => 'boolean',
    ];

    protected static function booted()
    {
        static::created(function ($notification) {
            broadcast(new NewNotification($notification));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
