<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SpaceAmenitiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Créer un espace de test s'il n'en existe pas
        $space = \App\Models\Space::create([
            'organisateur_id' => 1, // Assure-toi qu'un utilisateur avec ID 1 existe
            'title' => 'Espace Créatif Casablanca',
            'city' => 'Casablanca',
            'price_per_day' => 350.00,
            'description' => 'Un espace moderne et chaleureux pour vos événements professionnels.',
            'type' => 'Bureau',
            'capacite' => 20,
            'adresse' => 'Boulevard Mohammed V',
            'latitude' => 33.5731,
            'longitude' => -7.5898,
        ]);

        // Ajouter des équipements (amenities)
        $space->amenities()->createMany([
            ['icon' => 'wifi', 'label' => 'Connexion', 'value' => 'Fibre Optique'],
            ['icon' => 'snow', 'label' => 'Confort', 'value' => 'Climatisation'],
            ['icon' => 'coffee', 'label' => 'Services', 'value' => 'Café illimité'],
        ]);
    }
}
