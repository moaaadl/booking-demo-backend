<?php

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Organisateur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

it('maps signales filter and stats to flagged statuses', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $organizer = User::factory()->create([
        'role' => 'organisateur',
    ]);

    Organisateur::create([
        'user_id' => $organizer->id,
        'company' => 'Org',
        'bio' => null,
        'verified' => true,
    ]);

    $category = Categorie::create([
        'nom' => 'Business',
        'slug' => 'business',
        'description' => 'Business events',
        'actif' => true,
    ]);

    Evenement::create([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $category->id,
        'titre' => 'Event annule',
        'description' => 'desc',
        'date_debut' => now()->addDay(),
        'date_fin' => now()->addDays(2),
        'lieu' => 'Lieu A',
        'ville' => 'Casablanca',
        'adresse' => 'Adresse A',
        'capacite' => 100,
        'prix' => 120,
        'statut' => 'annule',
    ]);

    Evenement::create([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $category->id,
        'titre' => 'Event planifie',
        'description' => 'desc',
        'date_debut' => now()->addDays(3),
        'date_fin' => now()->addDays(4),
        'lieu' => 'Lieu B',
        'ville' => 'Rabat',
        'adresse' => 'Adresse B',
        'capacite' => 80,
        'prix' => 90,
        'statut' => 'planifie',
    ]);

    Sanctum::actingAs($admin);

    getJson('/api/admin/events?status=signales')
        ->assertOk()
        ->assertJsonPath('meta.stats.signales', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.statut', 'annule');
});
