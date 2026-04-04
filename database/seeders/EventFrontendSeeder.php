<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventFrontendSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // 1. Ensure we have an Organisateur
        $organisateurUser = User::firstOrCreate(
            ["email" => "organisateur@eventify.com"],
            [
                "nom" => "Manager",
                "prenom" => "Event",
                "mot_de_passe" => bcrypt("password123"),
                "role" => "organisateur",
            ],
        );

        DB::table("organisateurs")->updateOrInsert(
            ["user_id" => $organisateurUser->id],
            ["company" => "Eventify Corp", "verified" => true],
        );

        // 2. Create the exact Categories from the Mockup
        $categoriesNames = [
            "Musique",
            "Technologie",
            "Sport",
            "Arts & Culture",
            "Formation",
            "Théâtre",
        ];

        $categories = [];
        foreach ($categoriesNames as $name) {
            $categories[$name] = Categorie::firstOrCreate(
                ["slug" => Str::slug($name)],
                ["nom" => $name, "actif" => true],
            );
        }

        // 3. Create Events with realistic Moroccan data
        $events = [
            [
                "titre" => "Festival Boulevard des Jeunes Musiciens",
                "description" => "Le plus grand festival de musiques urbaines du Maroc. Pendant 4 jours, le Stade Mohammed V accueille les meilleurs artistes marocains et internationaux de hip-hop, reggae et musiques du monde. Une expérience incontournable pour les amateurs de musique live.",
                "categorie_id" => $categories["Musique"]->id,
                "date_debut" => "2026-05-08 18:00:00",
                "date_fin" => "2026-05-11 23:59:59",
                "ville" => "Casablanca",
                "lieu" => "Stade Mohammed V",
                "adresse" => "Rue Brahim Roudani, Casablanca",
                "latitude" => 33.5761,
                "longitude" => -7.6197,
                "prix" => 89.0,
                "image" => "https://images.unsplash.com/photo-1459749411175-04bf5292ceea?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 1000,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Gitex Africa 2026",
                "description" => "Le plus grand événement tech d'Afrique réunit 1 500 exposants et 130 000 visiteurs issus de 130 pays. Au programme : IA, cybersécurité, fintech et startups africaines. Networking, conférences de haut niveau et pitchs de startups durant 3 jours intensifs.",
                "categorie_id" => $categories["Technologie"]->id,
                "date_debut" => "2026-04-14 09:00:00",
                "date_fin" => "2026-04-16 18:00:00",
                "ville" => "Marrakech",
                "lieu" => "Palais des Congrès de Marrakech",
                "adresse" => "Avenue Mohammed VI, Hivernage, Marrakech",
                "latitude" => 31.6217,
                "longitude" => -7.9893,
                "prix" => 250.0,
                "image" => "https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 500,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Biennale d'Art Contemporain de Rabat",
                "description" => "La Biennale de Rabat expose les œuvres de 80 artistes africains et internationaux autour du thème 'Racines & Futur'. Installations, peintures, sculptures et performances numériques investissent les salles du Musée Mohammed VI pendant deux semaines.",
                "categorie_id" => $categories["Arts & Culture"]->id,
                "date_debut" => "2026-04-20 10:00:00",
                "date_fin" => "2026-05-04 18:00:00",
                "ville" => "Rabat",
                "lieu" => "Musée Mohammed VI d'Art Moderne et Contemporain",
                "adresse" => "Avenue Moulay Hassan, Quartier Hassan, Rabat",
                "latitude" => 34.0177,
                "longitude" => -6.8363,
                "prix" => 0.0,
                "image" => "https://www.chiaraalessio.com/images/projets/Mohammed_6_Rabat/MMVIBaptisteDVA-30.jpg",
                "capacite" => 200,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Marathon International de Tanger",
                "description" => "Courez le long de la Corniche de Tanger avec une vue imprenable sur le détroit de Gibraltar. Le marathon propose plusieurs distances : 42km, semi-marathon et 10km. Ouvert aux coureurs professionnels et amateurs. Médailles, ravitaillement et ambiance festive garantis.",
                "categorie_id" => $categories["Sport"]->id,
                "date_debut" => "2026-05-17 07:00:00",
                "date_fin" => "2026-05-17 13:00:00",
                "ville" => "Tanger",
                "lieu" => "Corniche de Tanger - Place du Grand Socco",
                "adresse" => "Avenue Mohamed VI, Corniche, Tanger",
                "latitude" => 35.7924,
                "longitude" => -5.8116,
                "prix" => 120.0,
                "image" => "https://images.unsplash.com/photo-1552674605-db6ffd4facb5?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 3000,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Festival National du Théâtre Professionnel",
                "description" => "La 24ème édition du Festival National du Théâtre Professionnel accueille les meilleures compagnies du Maroc et du monde arabe. Trois pièces par soir dans le cadre historique de la médina de Fès. Une nuit d'émotions et de culture dans la capitale spirituelle du Maroc.",
                "categorie_id" => $categories["Théâtre"]->id,
                "date_debut" => "2026-05-22 20:00:00",
                "date_fin" => "2026-05-29 23:30:00",
                "ville" => "Fès",
                "lieu" => "Théâtre Municipal de Fès",
                "adresse" => "Avenue Hassan II, Fès",
                "latitude" => 34.0339,
                "longitude" => -4.9998,
                "prix" => 150.0,
                "image" => "https://2msoread-ww.amagi.tv/mediasfiles/images/2022/06/20/slider_1655746719Moroccan-theatre-800x445.jpg",
                "capacite" => 150,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "UX Week Maroc — Masterclass Design",
                "description" => "Une journée intensive animée par des designers seniors de Google, Meta et des startups marocaines leaders. Au programme : design thinking, prototypage avancé, accessibilité et design systems. Chaque participant repart avec un portfolio enrichi et des méthodes applicables immédiatement.",
                "categorie_id" => $categories["Formation"]->id,
                "date_debut" => "2026-06-06 09:30:00",
                "date_fin" => "2026-06-06 17:30:00",
                "ville" => "Casablanca",
                "lieu" => "Technopark Casablanca",
                "adresse" => "Route de Nouasseur, Sidi Maarouf, Casablanca",
                "latitude" => 33.5349,
                "longitude" => -7.6516,
                "prix" => 500.0,
                "image" => "https://images.unsplash.com/photo-1561070791-2526d30994b5?q=80&w=2000&auto=format&fit=crop",
                "capacite" => 30,
                "organisateur_id" => $organisateurUser->id,
            ],
        ];

        foreach ($events as $event) {
            Evenement::firstOrCreate(
                ["titre" => $event["titre"]],
                $event,
            );
        }
    }
}
