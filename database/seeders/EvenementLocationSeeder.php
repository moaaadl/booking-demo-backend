<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EvenementLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Assigns GPS coordinates to events based on their city.
     */
    public function run(): void
    {
        // Moroccan city coordinates
        $cityCoordinates = [
            'Casablanca' => ['latitude' => 33.5731, 'longitude' => -7.5898],
            'Marrakech'  => ['latitude' => 31.6295, 'longitude' => -7.9811],
            'Rabat'      => ['latitude' => 34.0209, 'longitude' => -6.8416],
            'Tanger'     => ['latitude' => 35.7595, 'longitude' => -5.8340],
            'Fès'        => ['latitude' => 34.0331, 'longitude' => -5.0003],
            'Agadir'     => ['latitude' => 30.4278, 'longitude' => -9.5981],
            'Meknès'     => ['latitude' => 33.8937, 'longitude' => -5.5473],
            'Oujda'      => ['latitude' => 34.6867, 'longitude' => -1.9114],
        ];

        $evenements = \App\Models\Evenement::all();

        foreach ($evenements as $evenement) {
            // Skip if the event already has coordinates set by the seeder
            if ($evenement->latitude && $evenement->longitude) {
                continue;
            }

            $coords = $cityCoordinates[$evenement->ville] ?? $cityCoordinates['Casablanca'];

            $evenement->latitude  = $coords['latitude'];
            $evenement->longitude = $coords['longitude'];
            $evenement->save();
        }
    }
}
