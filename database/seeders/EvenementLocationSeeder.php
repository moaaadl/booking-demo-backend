<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EvenementLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            [
                'adresse' => '15 Rue de Rivoli',
                'ville' => 'Paris',
                'latitude' => 48.8566,
                'longitude' => 2.3522,
            ],
            [
                'adresse' => '10 Place Bellecour',
                'ville' => 'Lyon',
                'latitude' => 45.7578,
                'longitude' => 4.8320,
            ],
            [
                'adresse' => '2 Boulevard de la Libération',
                'ville' => 'Marseille',
                'latitude' => 43.2965,
                'longitude' => 5.3698,
            ],
            [
                'adresse' => '5 Avenue Jean Médecin',
                'ville' => 'Nice',
                'latitude' => 43.7102,
                'longitude' => 7.2620,
            ],
            [
                'adresse' => 'Mohammed V Avenue',
                'ville' => 'Casablanca',
                'latitude' => 33.5731,
                'longitude' => -7.5898,
            ],
            [
                'adresse' => 'Avenue Mohammed VI',
                'ville' => 'Marrakech',
                'latitude' => 31.6295,
                'longitude' => -7.9811,
            ]
        ];

        // On récupère tous les événements en base pour leur assigner une coordonnée GPS aléatoire
        $evenements = \App\Models\Evenement::all();

        foreach ($evenements as $evenement) {
            $randomLocation = $locations[array_rand($locations)];

            $evenement->adresse = $randomLocation['adresse'];
            $evenement->ville = $randomLocation['ville'];
            $evenement->latitude = $randomLocation['latitude'];
            $evenement->longitude = $randomLocation['longitude'];
            $evenement->save();
        }
    }
}
