<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Space;
use App\Http\Resources\SpaceResource;

class SpaceController extends Controller
{
    /**
     * Display the specified space.
     *
     * @param  int  $id
     * @return SpaceResource
     */
    public function show($id)
    {
        $space = Space::with('amenities')->findOrFail($id);
        return new SpaceResource($space);
    }
}
