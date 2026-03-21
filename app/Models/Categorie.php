<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $fillable = [
        'nom',
        'slug',
        'description',
        'actif',
    ];

    /**
     * Get the events for the category.
     */
    public function evenements()
    {
        return $this->hasMany(\App\Models\Evenement::class, 'categorie_id');
    }
}
