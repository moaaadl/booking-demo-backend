<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organisateur extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'company',
        'bio',
        'verified',
    ];

    protected $casts = [
        'verified' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evenements()
    {
        return $this->hasMany(Evenement::class, 'organisateur_id', 'user_id');
    }

    public function espaces()
    {
        return $this->hasMany(Space::class, 'organisateur_id', 'user_id');
    }
}
