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
        $organisateur = \Illuminate\Support\Facades\DB::table('organisateurs')->first();

        if (!$organisateur) {
            $user = \App\Models\User::firstOrCreate(
                ['email' => 'orga_espace@example.com'],
                [
                    'nom' => 'Organisateur',
                    'prenom' => 'Espace',
                    'mot_de_passe' => bcrypt('password'),
                    'role' => 'organisateur',
                ]
            );

            \Illuminate\Support\Facades\DB::table('organisateurs')->updateOrInsert(
                ['user_id' => $user->id],
                ['company' => 'Espace Co']
            );

            $organisateur = \Illuminate\Support\Facades\DB::table('organisateurs')->where('user_id', $user->id)->first();
        }

        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        \App\Models\Space::truncate();
        \App\Models\Amenity::truncate();
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        $spacesData = [
            [
                'title' => 'Le Hub Créatif',
                'city' => 'Casablanca',
                'price_per_day' => 800.00,
                'description' => 'Un espace de travail moderne avec une décoration industrielle, idéal pour les startups et les freelances. Comprend des salles de réunion privées et un espace lounge.',
                'type' => 'Coworking',
                'capacite' => 40,
                'adresse' => 'Angle Bd Anfa et Zerktouni',
                'latitude' => 33.589886,
                'longitude' => -7.632223,
                'photos' => json_encode([
                    'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?auto=format&fit=crop&q=80'
                ]),
                'amenities' => [
                    ['icon' => 'wifi', 'label' => 'Internet', 'value' => 'Fibre Optique 1Gbps'],
                    ['icon' => 'coffee', 'label' => 'Cafétéria', 'value' => 'Café et thé illimités'],
                    ['icon' => 'monitor', 'label' => 'Équipement', 'value' => 'Projecteur 4K'],
                ]
            ],
            [
                'title' => 'Villa Oasis Événementielle',
                'city' => 'Marrakech',
                'price_per_day' => 4500.00,
                'description' => 'Une somptueuse villa de style andalou avec piscine et grand jardin, idéale pour les mariages, soirées privées et séminaires d\'entreprise.',
                'type' => 'Villa',
                'capacite' => 120,
                'adresse' => 'Route de Gafsa, Palmeraie',
                'latitude' => 31.650892,
                'longitude' => -7.980685,
                'photos' => json_encode([
                    'https://images.unsplash.com/photo-1510798831971-661eb04b3739?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1588691881907-7590dbe42d05?auto=format&fit=crop&q=80'
                ]),
                'amenities' => [
                    ['icon' => 'swimming-pool', 'label' => 'Extérieur', 'value' => 'Piscine chauffée'],
                    ['icon' => 'music', 'label' => 'Sonorisation', 'value' => 'Système son pro'],
                    ['icon' => 'car', 'label' => 'Parking', 'value' => '50 places sécurisées'],
                ]
            ],
            [
                'title' => 'L\'Atelier Lumière',
                'city' => 'Rabat',
                'price_per_day' => 1200.00,
                'description' => 'Ancien atelier d\'artiste transformé en studio photo et espace de création. Baigné de lumière naturelle grâce à ses grandes baies vitrées.',
                'type' => 'Studio',
                'capacite' => 15,
                'adresse' => 'Quartier Hassan',
                'latitude' => 34.020882,
                'longitude' => -6.841650,
                'photos' => json_encode([
                    'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1516016147690-3aeec1c5f8aa?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1621293954908-907159247fc8?auto=format&fit=crop&q=80'
                ]),
                'amenities' => [
                    ['icon' => 'camera', 'label' => 'Photographie', 'value' => 'Fonds de couleur'],
                    ['icon' => 'sun', 'label' => 'Lumière', 'value' => 'Naturelle & Projecteurs'],
                    ['icon' => 'coffee', 'label' => 'Espace détente', 'value' => 'Coin salon'],
                ]
            ],
            [
                'title' => 'Sky Garden Rooftop',
                'city' => 'Tanger',
                'price_per_day' => 2500.00,
                'description' => 'Un rooftop exceptionnel avec vue panoramique sur le détroit de Gibraltar. Idéal pour des cocktails en fin de journée ou soirées privées.',
                'type' => 'Rooftop',
                'capacite' => 80,
                'adresse' => 'Boulevard Pasteur',
                'latitude' => 35.780654,
                'longitude' => -5.812365,
                'photos' => json_encode([
                    'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/2d/7e/c8/06/sky-garden-rooftop-terrace.jpg?w=900&h=500&s=1',
                    'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/2d/7e/c8/06/sky-garden-rooftop-terrace.jpg?w=900&h=500&s=1',
                    'https://dynamic-media-cdn.tripadvisor.com/media/photo-o/2d/7e/c8/06/sky-garden-rooftop-terrace.jpg?w=900&h=500&s=1'
                ]),
                'amenities' => [
                    ['icon' => 'wine', 'label' => 'Bar', 'value' => 'Bar complet aménagé'],
                    ['icon' => 'wind', 'label' => 'Vue', 'value' => 'Panoramique Mer'],
                    ['icon' => 'music', 'label' => 'Animation', 'value' => 'DJ Set autorisé'],
                ]
            ],
            [
                'title' => 'Palais des Congrès Atlas',
                'city' => 'Marrakech',
                'price_per_day' => 8500.00,
                'description' => 'Grande salle de conférence ultra-équipée pouvant accueillir des congrès internationaux, des lancements de produits ou de grands banquets.',
                'type' => 'Salle de Conférence',
                'capacite' => 500,
                'adresse' => 'Avenue Mohammed VI, Hivernage',
                'latitude' => 31.621458,
                'longitude' => -8.012547,
                'photos' => json_encode([
                    'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1561489396-888724a1543d?auto=format&fit=crop&q=80'
                ]),
                'amenities' => [
                    ['icon' => 'mic', 'label' => 'Scène', 'value' => 'Estrade et 10 micros'],
                    ['icon' => 'tv', 'label' => 'Écran', 'value' => 'Mur LED 12m'],
                    ['icon' => 'car', 'label' => 'Logistique', 'value' => 'Accès camions'],
                ]
            ],
            [
                'title' => 'L\'Espace Épuré',
                'city' => 'Casablanca',
                'price_per_day' => 600.00,
                'description' => 'Un espace minimaliste et calme, parfait pour des ateliers de formation, des séances de yoga ou des réunions stratégiques en petit comité.',
                'type' => 'Salle de formation',
                'capacite' => 25,
                'adresse' => 'Quartier Gauthier',
                'latitude' => 33.591245,
                'longitude' => -7.632541,
                'photos' => json_encode([
                    'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1600607686527-6fb886090705?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1497366412874-3415097a27e7?auto=format&fit=crop&q=80'
                ]),
                'amenities' => [
                    ['icon' => 'pen-tool', 'label' => 'Outils', 'value' => 'Tableaux blancs'],
                    ['icon' => 'coffee', 'label' => 'Pause', 'value' => 'Machine à café'],
                    ['icon' => 'sun', 'label' => 'Ambiance', 'value' => 'Calme & Lumineux'],
                ]
            ]
        ];

        foreach ($spacesData as $data) {
            $amenities = $data['amenities'];
            unset($data['amenities']);
            
            $data['organisateur_id'] = $organisateur->user_id;

            $space = \App\Models\Space::create($data);
            $space->amenities()->createMany($amenities);
        }
    }
}
