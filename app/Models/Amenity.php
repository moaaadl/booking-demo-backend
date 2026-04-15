<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Amenity extends Model
{
    protected $fillable = ['space_id', 'icon', 'label', 'value'];

    public function space()
    {
        return $this->belongsTo(Space::class, 'space_id');
    }
}
