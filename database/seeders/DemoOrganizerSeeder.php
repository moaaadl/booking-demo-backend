<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\PaiementEvenement;
use App\Models\ReservationTicket;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoOrganizerSeeder extends Seeder
{
    /**
     * Seed for a specific organizer with clean real-like data.
     */
    public function run(): void
    {
        // 1. Create the requested organizer user
        $organizer = User::firstOrCreate(
            ['email' => 'user@mail.com'],
            [
                'name' => 'Event Manager Pro',
                'password' => Hash::make('user1234'),
                'role' => 'organisateur',
                'avatar' => null // Clean init
            ]
        );

        DB::table('organisateurs')->updateOrInsert(
            ['user_id' => $organizer->id],
            ['company' => 'Premium Events Morocco', 'verified' => true],
        );

        // Dummy client to hold the reservations
        $client = User::firstOrCreate(
            ['email' => 'clientdemo@mail.com'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('client1234'),
                'role' => 'client',
            ]
        );

        // 2. Fetch or Create some categories
        $categoriesNames = ['Musique', 'Technologie', 'Sport'];
        $catIds = [];
        foreach ($categoriesNames as $name) {
            $catIds[] = Categorie::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['nom' => $name, 'actif' => true],
            )->id;
        }

        // 3. Create realistic events hosted by this organizer
        $eventsData = [
            [
                'titre' => 'Africa Tech Summit 2026',
                'description' => 'Rejoignez les leaders de la tech en Afrique pour 3 jours d\'apprentissage, de réseautage et d\'innovation. Conférences, ateliers et présentation de startups.',
                'categorie_id' => $catIds[1],
                'date_debut' => Carbon::now()->addDays(20)->format('Y-m-d 09:00:00'),
                'date_fin' => Carbon::now()->addDays(23)->format('Y-m-d 18:00:00'),
                'ville' => 'Casablanca',
                'lieu' => 'Palais des Congrès de Casablanca',
                'adresse' => 'Boulevard de la Corniche, Aïn Diab',
                'prix' => 450.0,
                'image' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1600&q=80',
                'capacite' => 1500,
                'organisateur_id' => $organizer->id,
            ],
            [
                'titre' => 'Concert Acoustique au Musée',
                'description' => 'Un concert intimiste au cœur du musée. Découvrez les grands classiques de la musique pop rock revisités dans une version acoustique inédite.',
                'categorie_id' => $catIds[0],
                'date_debut' => Carbon::now()->subDays(5)->format('Y-m-d 20:00:00'), // Past event
                'date_fin' => Carbon::now()->subDays(5)->format('Y-m-d 23:00:00'),
                'ville' => 'Rabat',
                'lieu' => 'Musée Mohammed VI',
                'adresse' => 'Avenue Moulay Hassan',
                'prix' => 120.0,
                'image' => 'https://images.unsplash.com/photo-1459749411175-04bf5292ceea?w=1600&q=80',
                'capacite' => 300,
                'organisateur_id' => $organizer->id,
            ],
            [
                'titre' => 'Semi-Marathon des Palmiers',
                'description' => 'Participez à la 5ème édition du semi-marathon au cœur de l\'oasis millénaire. Les coureurs profiteront d\'un parcours plat, rapide et bordé de palmiers.',
                'categorie_id' => $catIds[2],
                'date_debut' => Carbon::now()->addDays(45)->format('Y-m-d 08:00:00'),
                'date_fin' => Carbon::now()->addDays(45)->format('Y-m-d 12:00:00'),
                'ville' => 'Marrakech',
                'lieu' => 'Place Jemaa el-Fna',
                'adresse' => 'Place Jemaa el-Fna, Marrakech',
                'prix' => 80.0,
                'image' => 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=1600&q=80',
                'capacite' => 2000,
                'organisateur_id' => $organizer->id,
            ],
        ];

        $events = [];
        foreach ($eventsData as $data) {
            $events[] = Evenement::updateOrCreate(
                ['titre' => $data['titre'], 'organisateur_id' => $organizer->id],
                $data
            );
        }

        // 4. Generate some reservations over the last 3 months to populate the graphs
        foreach ($events as $event) {
            // 4 to 8 reservations per event
            $reservationsCount = rand(4, 8);
            
            for ($i = 0; $i < $reservationsCount; $i++) {
                $nbTickets = rand(1, 4);
                $montantTotal = $event->prix * $nbTickets;
                $reference = 'RES-' . strtoupper(Str::random(10));
                
                // Random created_at between 90 days ago and today
                $randomDate = Carbon::now()->subDays(rand(1, 90));

                $reservation = ReservationTicket::create([
                    'user_id' => $client->id,
                    'evenement_id' => $event->id,
                    'reference' => $reference,
                    'nb_tickets' => $nbTickets,
                    'montant_total' => $montantTotal,
                    'statut' => 'confirme',
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);

                for ($j = 0; $j < $nbTickets; $j++) {
                    Ticket::create([
                        'reservation_id' => $reservation->id,
                        'numero' => 'TKT-' . strtoupper(Str::random(8)),
                        'statut' => 'valide',
                        'created_at' => $randomDate,
                        'updated_at' => $randomDate,
                    ]);
                }

                PaiementEvenement::create([
                    'reservation_id' => $reservation->id,
                    'montant' => $montantTotal,
                    'methode' => 'carte',
                    'statut' => 'paye',
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);
            }
        }
        
        $this->command->info('✅ Seeded demo organizer (user@mail.com / user1234) with events, reservations, and sales analytics.');
    }
}
