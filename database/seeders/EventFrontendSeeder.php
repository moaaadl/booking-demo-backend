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
                "nom" => "Event",
                "prenom" => "Manager",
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

        // 3. Create the exact Events from the Mockup
        $events = [
            [
                "titre" => "Festival de Musique d'Été",
                "categorie_id" => $categories["Musique"]->id,
                "date_debut" => "2026-03-15 18:00:00",
                "date_fin" => "2026-03-15 23:59:59",
                "ville" => "Casablanca",
                "lieu" => "Stade Mohammed V", // dummy
                "prix" => 89.0,
                "image" =>
                    "https://images.unsplash.com/photo-1459749411175-04bf5292ceea?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 1000,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Tech Summit Morocco 2026",
                "categorie_id" => $categories["Technologie"]->id,
                "date_debut" => "2026-03-22 09:00:00",
                "date_fin" => "2026-03-23 18:00:00",
                "ville" => "Marrakech",
                "lieu" => "Palais des Congrès",
                "prix" => 250.0,
                "image" =>
                    "https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 500,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Exposition d'Art Contemporain",
                "categorie_id" => $categories["Arts & Culture"]->id,
                "date_debut" => "2026-04-05 10:00:00",
                "date_fin" => "2026-04-10 18:00:00",
                "ville" => "Rabat",
                "lieu" => "Musée Mohammed VI",
                "prix" => 0.0, // Gratuit
                "image" =>
                    "https://www.chiaraalessio.com/images/projets/Mohammed_6_Rabat/MMVIBaptisteDVA-30.jpg",
                "capacite" => 200,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Marathon de Tanger",
                "categorie_id" => $categories["Sport"]->id,
                "date_debut" => "2026-04-12 07:00:00",
                "date_fin" => "2026-04-12 12:00:00",
                "ville" => "Tanger",
                "lieu" => "Corniche de Tanger",
                "prix" => 120.0,
                "image" =>
                    "https://images.unsplash.com/photo-1552674605-db6ffd4facb5?q=80&w=2670&auto=format&fit=crop",
                "capacite" => 3000,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Nuit du Théâtre Classique",
                "categorie_id" => $categories["Théâtre"]->id,
                "date_debut" => "2026-04-18 20:00:00",
                "date_fin" => "2026-04-18 23:00:00",
                "ville" => "Fès",
                "lieu" => "Complexe Culturel",
                "prix" => 150.0,
                "image" =>
                    "https://2msoread-ww.amagi.tv/mediasfiles/images/2022/06/20/slider_1655746719Moroccan-theatre-800x445.jpg",
                "capacite" => 150,
                "organisateur_id" => $organisateurUser->id,
            ],
            [
                "titre" => "Workshop UI/UX Design",
                "categorie_id" => $categories["Formation"]->id,
                "date_debut" => "2026-04-25 10:00:00",
                "date_fin" => "2026-04-25 16:00:00",
                "ville" => "Casablanca",
                "lieu" => "Technopark",
                "prix" => 500.0,
                "image" =>
                    "https://images.unsplash.com/photo-1561070791-2526d30994b5?q=80&w=2000&auto=format&fit=crop",
                "capacite" => 30,
                "organisateur_id" => $organisateurUser->id,
            ],
        ];

        foreach ($events as $event) {
            Evenement::firstOrCreate(
                ["titre" => $event["titre"]], // check if it exists
                $event,
            );
        }
    }
}
