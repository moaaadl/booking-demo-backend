<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Space;
use App\Http\Resources\SpaceResource;

class SpaceController extends Controller
{
    public function index()
    {
        $spaces = Space::all();
        return SpaceResource::collection($spaces);
    }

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

    public function bookedDates($id)
    {
        $space = Space::findOrFail($id);
        $reservations = \App\Models\ReservationEspace::where('espace_id', $id)
            ->where('statut', '!=', 'annule')
            ->get(['date_debut', 'date_fin']);

        $bookedDates = [];
        foreach ($reservations as $res) {
            $start = \Carbon\Carbon::parse($res->date_debut);
            $end = \Carbon\Carbon::parse($res->date_fin);
            while ($start->lte($end)) {
                $bookedDates[] = $start->format('Y-m-d');
                $start->addDay();
            }
        }

        return response()->json(['booked_dates' => $bookedDates]);
    }
}
