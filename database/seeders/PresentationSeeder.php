<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Notification;
use App\Models\PaiementEspace;
use App\Models\PaiementEvenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use App\Models\Space;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * PresentationSeeder — clean, realistic Moroccan data ready for a teacher demo.
 *
 * Accounts created:
 *  • admin@eventify.ma        / Admin1234!   (role: admin)
 *  • organisateur@eventify.ma / Orga1234!    (role: organisateur)
 *  • client@eventify.ma       / Client1234!  (role: client)
 */
class PresentationSeeder extends Seeder
{
    public function run(): void
    {
        // ══════════════════════════════════════════════════
        // 1. USERS
        // ══════════════════════════════════════════════════

        $admin = User::create([
            'name'     => 'Admin Eventify',
            'email'    => 'admin@eventify.ma',
            'password' => Hash::make('Admin1234!'),
            'role'     => 'admin',
        ]);

        $organizer = User::create([
            'name'     => 'Karim Benjelloun',
            'email'    => 'organisateur@eventify.ma',
            'password' => Hash::make('Orga1234!'),
            'role'     => 'organisateur',
        ]);

        DB::table('organisateurs')->insert([
            'user_id' => $organizer->id,
            'company' => 'Benjelloun Events Morocco',
            'verified' => true,
            'website'  => 'https://benjelloun-events.ma',
        ]);

        $client = User::create([
            'name'     => 'Salma Ait Brahim',
            'email'    => 'client@eventify.ma',
            'password' => Hash::make('Client1234!'),
            'role'     => 'client',
        ]);

        // ══════════════════════════════════════════════════
        // 2. CATEGORIES
        // ══════════════════════════════════════════════════

        $categories = collect([
            'Musique',
            'Technologie',
            'Sport',
            'Arts & Culture',
            'Formation',
            'Théâtre',
        ])->mapWithKeys(fn ($name) => [
            $name => Categorie::create(['nom' => $name, 'slug' => Str::slug($name), 'actif' => true]),
        ]);

        // ══════════════════════════════════════════════════
        // 3. EVENTS  (all future dates so they show as "upcoming")
        // ══════════════════════════════════════════════════

        $eventsData = [
            [
                'titre'          => 'Festival Boulevard des Jeunes Musiciens',
                'description'    => 'Le plus grand festival de musiques urbaines du Maroc. Pendant 4 jours, le Stade Mohammed V accueille les meilleurs artistes marocains et internationaux de hip-hop, reggae et musiques du monde.',
                'categorie_id'   => $categories['Musique']->id,
                'date_debut'     => Carbon::now()->addDays(15)->setTime(18, 0),
                'date_fin'       => Carbon::now()->addDays(19)->setTime(23, 59),
                'ville'          => 'Casablanca',
                'lieu'           => 'Stade Mohammed V',
                'adresse'        => 'Rue Brahim Roudani, Casablanca',
                'latitude'       => 33.5761,
                'longitude'      => -7.6197,
                'prix'           => 89.00,
                'capacite'       => 1000,
                'image'          => 'https://images.unsplash.com/photo-1459749411175-04bf5292ceea?q=80&w=2670&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
            [
                'titre'          => 'Gitex Africa 2026',
                'description'    => "Le plus grand événement tech d'Afrique réunit 1 500 exposants et 130 000 visiteurs. IA, cybersécurité, fintech et startups africaines. Networking, conférences et pitchs de startups durant 3 jours intensifs.",
                'categorie_id'   => $categories['Technologie']->id,
                'date_debut'     => Carbon::now()->addDays(22)->setTime(9, 0),
                'date_fin'       => Carbon::now()->addDays(25)->setTime(18, 0),
                'ville'          => 'Marrakech',
                'lieu'           => 'Palais des Congrès de Marrakech',
                'adresse'        => 'Avenue Mohammed VI, Hivernage, Marrakech',
                'latitude'       => 31.6217,
                'longitude'      => -7.9893,
                'prix'           => 250.00,
                'capacite'       => 500,
                'image'          => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=2670&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
            [
                'titre'          => "Biennale d'Art Contemporain de Rabat",
                'description'    => "La Biennale de Rabat expose les œuvres de 80 artistes africains et internationaux autour du thème 'Racines & Futur'. Installations, peintures, sculptures et performances numériques.",
                'categorie_id'   => $categories['Arts & Culture']->id,
                'date_debut'     => Carbon::now()->addDays(30)->setTime(10, 0),
                'date_fin'       => Carbon::now()->addDays(44)->setTime(18, 0),
                'ville'          => 'Rabat',
                'lieu'           => "Musée Mohammed VI d'Art Moderne et Contemporain",
                'adresse'        => 'Avenue Moulay Hassan, Quartier Hassan, Rabat',
                'latitude'       => 34.0177,
                'longitude'      => -6.8363,
                'prix'           => 0.00,
                'capacite'       => 200,
                'image'          => 'https://images.unsplash.com/photo-1531243269054-5ebf6f34081e?q=80&w=2670&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
            [
                'titre'          => 'Marathon International de Tanger',
                'description'    => 'Courez le long de la Corniche de Tanger avec une vue imprenable sur le détroit de Gibraltar. Distances : 42km, semi-marathon et 10km. Médailles, ravitaillement et ambiance festive.',
                'categorie_id'   => $categories['Sport']->id,
                'date_debut'     => Carbon::now()->addDays(37)->setTime(7, 0),
                'date_fin'       => Carbon::now()->addDays(37)->setTime(13, 0),
                'ville'          => 'Tanger',
                'lieu'           => 'Corniche de Tanger — Place du Grand Socco',
                'adresse'        => 'Avenue Mohamed VI, Corniche, Tanger',
                'latitude'       => 35.7924,
                'longitude'      => -5.8116,
                'prix'           => 120.00,
                'capacite'       => 3000,
                'image'          => 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?q=80&w=2670&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
            [
                'titre'          => 'Festival National du Théâtre Professionnel',
                'description'    => "La 24ème édition accueille les meilleures compagnies du Maroc et du monde arabe. Trois pièces par soir dans le cadre historique de la médina de Fès.",
                'categorie_id'   => $categories['Théâtre']->id,
                'date_debut'     => Carbon::now()->addDays(52)->setTime(20, 0),
                'date_fin'       => Carbon::now()->addDays(59)->setTime(23, 30),
                'ville'          => 'Fès',
                'lieu'           => 'Théâtre Municipal de Fès',
                'adresse'        => 'Avenue Hassan II, Fès',
                'latitude'       => 34.0339,
                'longitude'      => -4.9998,
                'prix'           => 150.00,
                'capacite'       => 150,
                'image'          => 'https://images.unsplash.com/photo-1507676184212-d03ab07a01bf?q=80&w=2669&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
            [
                'titre'          => 'UX Week Maroc — Masterclass Design',
                'description'    => 'Une journée intensive animée par des designers seniors de Google, Meta et des startups marocaines leaders. Design thinking, prototypage avancé, accessibilité et design systems.',
                'categorie_id'   => $categories['Formation']->id,
                'date_debut'     => Carbon::now()->addDays(66)->setTime(9, 30),
                'date_fin'       => Carbon::now()->addDays(66)->setTime(17, 30),
                'ville'          => 'Casablanca',
                'lieu'           => 'Technopark Casablanca',
                'adresse'        => 'Route de Nouasseur, Sidi Maarouf, Casablanca',
                'latitude'       => 33.5349,
                'longitude'      => -7.6516,
                'prix'           => 500.00,
                'capacite'       => 30,
                'image'          => 'https://images.unsplash.com/photo-1561070791-2526d30994b5?q=80&w=2000&auto=format&fit=crop',
                'statut'         => 'publie',
                'organisateur_id'=> $organizer->id,
            ],
        ];

        $events = [];
        foreach ($eventsData as $data) {
            $events[] = Evenement::create($data);
        }

        // ══════════════════════════════════════════════════
        // 4. SPACES
        // ══════════════════════════════════════════════════

        $spacesData = [
            [
                'title'        => 'Le Hub Créatif',
                'city'         => 'Casablanca',
                'price_per_day'=> 800.00,
                'description'  => 'Un espace de travail moderne avec une décoration industrielle, idéal pour les startups et les freelances. Comprend des salles de réunion privées et un espace lounge.',
                'type'         => 'Coworking',
                'capacite'     => 40,
                'adresse'      => 'Angle Bd Anfa et Zerktouni',
                'latitude'     => 33.589886,
                'longitude'    => -7.632223,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'wifi',    'label' => 'Internet',   'value' => 'Fibre Optique 1Gbps'],
                    ['icon' => 'coffee',  'label' => 'Cafétéria',  'value' => 'Café et thé illimités'],
                    ['icon' => 'monitor', 'label' => 'Équipement', 'value' => 'Projecteur 4K'],
                ],
            ],
            [
                'title'        => 'Villa Oasis Événementielle',
                'city'         => 'Marrakech',
                'price_per_day'=> 4500.00,
                'description'  => "Une somptueuse villa de style andalou avec piscine et grand jardin, idéale pour les mariages, soirées privées et séminaires d'entreprise.",
                'type'         => 'Villa',
                'capacite'     => 120,
                'adresse'      => 'Route de Gafsa, Palmeraie',
                'latitude'     => 31.650892,
                'longitude'    => -7.980685,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1510798831971-661eb04b3739?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1588691881907-7590dbe42d05?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'droplet', 'label' => 'Extérieur',    'value' => 'Piscine chauffée'],
                    ['icon' => 'music',   'label' => 'Sonorisation', 'value' => 'Système son professionnel'],
                    ['icon' => 'car',     'label' => 'Parking',      'value' => '50 places sécurisées'],
                ],
            ],
            [
                'title'        => "L'Atelier Lumière",
                'city'         => 'Rabat',
                'price_per_day'=> 1200.00,
                'description'  => "Ancien atelier d'artiste transformé en studio photo et espace de création. Baigné de lumière naturelle grâce à ses grandes baies vitrées.",
                'type'         => 'Studio',
                'capacite'     => 15,
                'adresse'      => 'Quartier Hassan',
                'latitude'     => 34.020882,
                'longitude'    => -6.841650,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1516016147690-3aeec1c5f8aa?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1621293954908-907159247fc8?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'camera', 'label' => 'Photographie', 'value' => 'Fonds de couleur'],
                    ['icon' => 'sun',    'label' => 'Lumière',      'value' => 'Naturelle & Projecteurs'],
                    ['icon' => 'coffee', 'label' => 'Espace détente','value' => 'Coin salon'],
                ],
            ],
            [
                'title'        => 'Sky Garden Rooftop',
                'city'         => 'Tanger',
                'price_per_day'=> 2500.00,
                'description'  => "Un rooftop exceptionnel avec vue panoramique sur le détroit de Gibraltar. Idéal pour des cocktails en fin de journée ou soirées privées.",
                'type'         => 'Rooftop',
                'capacite'     => 80,
                'adresse'      => 'Boulevard Pasteur',
                'latitude'     => 35.780654,
                'longitude'    => -5.812365,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1600607686527-6fb886090705?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'wine',  'label' => 'Bar',       'value' => 'Bar complet aménagé'],
                    ['icon' => 'wind',  'label' => 'Vue',        'value' => 'Panoramique Mer'],
                    ['icon' => 'music', 'label' => 'Animation', 'value' => 'DJ Set autorisé'],
                ],
            ],
            [
                'title'        => 'Palais des Congrès Atlas',
                'city'         => 'Marrakech',
                'price_per_day'=> 8500.00,
                'description'  => "Grande salle de conférence ultra-équipée pouvant accueillir des congrès internationaux, des lancements de produits ou de grands banquets.",
                'type'         => 'Salle de Conférence',
                'capacite'     => 500,
                'adresse'      => 'Avenue Mohammed VI, Hivernage',
                'latitude'     => 31.621458,
                'longitude'    => -8.012547,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1561489396-888724a1543d?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'mic', 'label' => 'Scène',    'value' => 'Estrade et 10 micros'],
                    ['icon' => 'tv',  'label' => 'Écran',    'value' => 'Mur LED 12m'],
                    ['icon' => 'car', 'label' => 'Logistique','value' => 'Accès camions'],
                ],
            ],
            [
                'title'        => "L'Espace Épuré",
                'city'         => 'Casablanca',
                'price_per_day'=> 600.00,
                'description'  => "Un espace minimaliste et calme, parfait pour des ateliers de formation, des séances de yoga ou des réunions stratégiques en petit comité.",
                'type'         => 'Salle de formation',
                'capacite'     => 25,
                'adresse'      => 'Quartier Gauthier',
                'latitude'     => 33.591245,
                'longitude'    => -7.632541,
                'photos'       => json_encode([
                    'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1600607686527-6fb886090705?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1497366412874-3415097a27e7?auto=format&fit=crop&q=80',
                ]),
                'amenities' => [
                    ['icon' => 'pen-tool', 'label' => 'Outils',   'value' => 'Tableaux blancs'],
                    ['icon' => 'coffee',   'label' => 'Pause',    'value' => 'Machine à café'],
                    ['icon' => 'sun',      'label' => 'Ambiance', 'value' => 'Calme & Lumineux'],
                ],
            ],
        ];

        $spaces = [];
        foreach ($spacesData as $data) {
            $amenities = $data['amenities'];
            unset($data['amenities']);
            $data['organisateur_id'] = $organizer->id;
            $space = Space::create($data);
            $space->amenities()->createMany($amenities);
            $spaces[] = $space;
        }

        // ══════════════════════════════════════════════════
        // 5. EVENT RESERVATIONS  (mix of statuses for dashboard demo)
        // ══════════════════════════════════════════════════

        $eventReservations = [
            // confirmed + paid
            ['event' => $events[0], 'nb' => 2, 'statut' => 'confirme', 'paiement' => 'paye',     'methode' => 'stripe',  'days_ago' => 5],
            ['event' => $events[1], 'nb' => 1, 'statut' => 'confirme', 'paiement' => 'paye',     'methode' => 'paypal',  'days_ago' => 3],
            ['event' => $events[2], 'nb' => 3, 'statut' => 'confirme', 'paiement' => 'paye',     'methode' => 'stripe',  'days_ago' => 7],
            // pending
            ['event' => $events[3], 'nb' => 2, 'statut' => 'en_attente','paiement'=> 'en_attente','methode'=> 'stripe',  'days_ago' => 1],
            // cancelled + refunded
            ['event' => $events[4], 'nb' => 1, 'statut' => 'annule',   'paiement' => 'rembourse', 'methode' => 'paypal', 'days_ago' => 10],
        ];

        foreach ($eventReservations as $r) {
            $ref   = 'RES-' . strtoupper(Str::random(8));
            $total = $r['event']->prix * $r['nb'];
            $date  = Carbon::now()->subDays($r['days_ago']);

            $reservation = ReservationTicket::create([
                'user_id'      => $client->id,
                'evenement_id' => $r['event']->id,
                'reference'    => $ref,
                'nb_tickets'   => $r['nb'],
                'montant_total'=> $total,
                'statut'       => $r['statut'],
                'created_at'   => $date,
                'updated_at'   => $date,
            ]);

            for ($i = 0; $i < $r['nb']; $i++) {
                Ticket::create([
                    'reservation_id'   => $reservation->id,
                    'numero'           => 'TKT-' . strtoupper(Str::random(8)),
                    'statut'           => $r['statut'] === 'annule' ? 'annule' : 'valide',
                    'image_path_qr_code'=> null,
                    'created_at'       => $date,
                    'updated_at'       => $date,
                ]);
            }

            PaiementEvenement::create([
                'reservation_id' => $reservation->id,
                'montant'        => $total,
                'methode'        => $r['methode'],
                'statut'         => $r['paiement'],
                'created_at'     => $date,
                'updated_at'     => $date,
            ]);
        }

        // ── Historical reservations for analytics charts (last 3 months) ──
        foreach ($events as $event) {
            for ($i = 0; $i < rand(6, 12); $i++) {
                $nb    = rand(1, 4);
                $total = $event->prix * $nb;
                $ref   = 'RES-' . strtoupper(Str::random(8));
                $date  = Carbon::now()->subDays(rand(5, 90));

                $reservation = ReservationTicket::create([
                    'user_id'      => $client->id,
                    'evenement_id' => $event->id,
                    'reference'    => $ref,
                    'nb_tickets'   => $nb,
                    'montant_total'=> $total,
                    'statut'       => 'confirme',
                    'created_at'   => $date,
                    'updated_at'   => $date,
                ]);

                for ($j = 0; $j < $nb; $j++) {
                    Ticket::create([
                        'reservation_id'    => $reservation->id,
                        'numero'            => 'TKT-' . strtoupper(Str::random(8)),
                        'statut'            => 'valide',
                        'image_path_qr_code'=> null,
                        'created_at'        => $date,
                        'updated_at'        => $date,
                    ]);
                }

                PaiementEvenement::create([
                    'reservation_id' => $reservation->id,
                    'montant'        => $total,
                    'methode'        => $i % 2 === 0 ? 'stripe' : 'paypal',
                    'statut'         => 'paye',
                    'created_at'     => $date,
                    'updated_at'     => $date,
                ]);
            }
        }

        // ══════════════════════════════════════════════════
        // 6. SPACE RESERVATIONS
        // ══════════════════════════════════════════════════

        $spaceReservations = [
            [
                'space'      => $spaces[0],
                'date_debut' => Carbon::now()->addDays(5)->toDateString(),
                'date_fin'   => Carbon::now()->addDays(5)->toDateString(),
                'heure_debut'=> '09:00',
                'heure_fin'  => '18:00',
                'statut'     => 'confirme',
                'methode'    => 'stripe',
            ],
            [
                'space'      => $spaces[1],
                'date_debut' => Carbon::now()->addDays(12)->toDateString(),
                'date_fin'   => Carbon::now()->addDays(13)->toDateString(),
                'heure_debut'=> '08:00',
                'heure_fin'  => '22:00',
                'statut'     => 'en_attente',
                'methode'    => 'paypal',
            ],
            [
                'space'      => $spaces[2],
                'date_debut' => Carbon::now()->addDays(20)->toDateString(),
                'date_fin'   => Carbon::now()->addDays(20)->toDateString(),
                'heure_debut'=> '14:00',
                'heure_fin'  => '20:00',
                'statut'     => 'confirme',
                'methode'    => 'stripe',
            ],
            [
                'space'      => $spaces[3],
                'date_debut' => Carbon::now()->subDays(3)->toDateString(),
                'date_fin'   => Carbon::now()->subDays(2)->toDateString(),
                'heure_debut'=> '10:00',
                'heure_fin'  => '23:00',
                'statut'     => 'annule',
                'methode'    => 'paypal',
            ],
        ];

        foreach ($spaceReservations as $r) {
            $jours   = max(1, Carbon::parse($r['date_debut'])->diffInDays(Carbon::parse($r['date_fin'])) + 1);
            $montant = $r['space']->price_per_day * $jours;
            $ref     = 'ESP-' . strtoupper(Str::random(8));

            $reservationEspace = ReservationEspace::create([
                'user_id'      => $client->id,
                'espace_id'    => $r['space']->id,
                'reference'    => $ref,
                'date_debut'   => $r['date_debut'],
                'date_fin'     => $r['date_fin'],
                'heure_debut'  => $r['heure_debut'],
                'heure_fin'    => $r['heure_fin'],
                'montant_total'=> $montant,
                'statut'       => $r['statut'],
            ]);

            PaiementEspace::create([
                'reservation_espace_id' => $reservationEspace->id,
                'reference_transaction' => 'TXN-' . strtoupper(Str::random(10)),
                'montant'               => $montant,
                'methode'               => $r['methode'],
                'statut'                => $r['statut'] === 'confirme' ? 'paye' : ($r['statut'] === 'annule' ? 'rembourse' : 'en_attente'),
            ]);
        }

        // ══════════════════════════════════════════════════
        // 7. REVIEWS  (for past events — realistic Moroccan feedback)
        // ══════════════════════════════════════════════════

        $reviewsData = [
            ['event' => $events[0], 'rating' => 5, 'comment' => 'Une expérience incroyable ! L\'ambiance était électrisante et l\'organisation parfaite. Je reviendrai sans hésiter.'],
            ['event' => $events[0], 'rating' => 4, 'comment' => 'Très bon festival, artistes de qualité. Petit bémol sur les files d\'attente à l\'entrée.'],
            ['event' => $events[1], 'rating' => 5, 'comment' => 'Gitex Africa dépasse toutes mes attentes. Les conférences sur l\'IA étaient particulièrement enrichissantes.'],
            ['event' => $events[1], 'rating' => 4, 'comment' => 'Excellent networking, beaucoup de startups innovantes. L\'événement phare de la tech africaine.'],
            ['event' => $events[2], 'rating' => 5, 'comment' => 'Des œuvres bouleversantes et une scénographie magnifique. La Biennale honore le talent africain.'],
            ['event' => $events[3], 'rating' => 4, 'comment' => 'Le parcours le long de la Corniche est magnifique. Organisation impeccable, ravitaillement au top.'],
        ];

        foreach ($reviewsData as $r) {
            DB::table('reviews')->insert([
                'user_id'      => $client->id,
                'evenement_id' => $r['event']->id,
                'rating'       => $r['rating'],
                'comment'      => $r['comment'],
                'created_at'   => Carbon::now()->subDays(rand(1, 14)),
                'updated_at'   => Carbon::now(),
            ]);
        }

        // ══════════════════════════════════════════════════
        // 8. NOTIFICATIONS
        // ══════════════════════════════════════════════════

        $notifications = [
            // Client notifications
            [
                'user_id' => $client->id,
                'titre'   => 'Bienvenue sur Eventify ! 🎉',
                'message' => 'Bonjour Salma, découvrez les meilleurs événements et espaces au Maroc. Commencez à explorer dès maintenant !',
                'type'    => 'info',
                'lu'      => true,
            ],
            [
                'user_id' => $client->id,
                'titre'   => 'Réservation confirmée',
                'message' => 'Votre réservation pour "Festival Boulevard des Jeunes Musiciens" a été confirmée. 2 billets réservés.',
                'type'    => 'success',
                'lu'      => true,
            ],
            [
                'user_id' => $client->id,
                'titre'   => 'Réservation confirmée',
                'message' => 'Votre réservation pour "Gitex Africa 2026" a été confirmée. 1 billet réservé.',
                'type'    => 'success',
                'lu'      => false,
            ],
            [
                'user_id' => $client->id,
                'titre'   => 'Rappel événement',
                'message' => '"Biennale d\'Art Contemporain de Rabat" commence dans 3 jours. Préparez-vous !',
                'type'    => 'info',
                'lu'      => false,
            ],
            // Admin notifications
            [
                'user_id' => $admin->id,
                'titre'   => 'Nouvelle inscription',
                'message' => 'Salma Ait Brahim (client@eventify.ma) vient de s\'inscrire sur la plateforme.',
                'type'    => 'info',
                'lu'      => false,
            ],
            [
                'user_id' => $admin->id,
                'titre'   => 'Rapport hebdomadaire',
                'message' => 'Cette semaine : 5 nouvelles réservations événements, 4 réservations espaces, +2 400 MAD de revenus.',
                'type'    => 'success',
                'lu'      => false,
            ],
            // Organizer notifications
            [
                'user_id' => $organizer->id,
                'titre'   => 'Nouvelle réservation',
                'message' => 'Salma Ait Brahim a réservé 2 billets pour "Festival Boulevard des Jeunes Musiciens".',
                'type'    => 'success',
                'lu'      => true,
            ],
            [
                'user_id' => $organizer->id,
                'titre'   => 'Avis reçu ⭐⭐⭐⭐⭐',
                'message' => '"Une expérience incroyable !" — Salma Ait Brahim a laissé un avis 5 étoiles sur votre événement.',
                'type'    => 'success',
                'lu'      => false,
            ],
        ];

        foreach ($notifications as $n) {
            Notification::create($n);
        }

        // ══════════════════════════════════════════════════
        // DONE
        // ══════════════════════════════════════════════════

        $this->command->newLine();
        $this->command->info('╔══════════════════════════════════════════════════╗');
        $this->command->info('║         ✅  PRESENTATION DATA SEEDED             ║');
        $this->command->info('╠══════════════════════════════════════════════════╣');
        $this->command->info('║  👤 admin@eventify.ma        | Admin1234!        ║');
        $this->command->info('║  🎪 organisateur@eventify.ma | Orga1234!         ║');
        $this->command->info('║  🙋 client@eventify.ma       | Client1234!       ║');
        $this->command->info('╠══════════════════════════════════════════════════╣');
        $this->command->info('║  📅 6 events  |  🏢 6 spaces  |  🎫 9 reservations ║');
        $this->command->info('║  ⭐ 6 reviews |  🔔 8 notifications               ║');
        $this->command->info('╚══════════════════════════════════════════════════╝');
    }
}
