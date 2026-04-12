<?php

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Organisateur;
use App\Models\ReservationEspace;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

it('returns activity feed with modern event statuses and space title field', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $organizer = User::factory()->create([
        'role' => 'organisateur',
    ]);

    $client = User::factory()->create([
        'role' => 'client',
        'name' => 'Client Test',
    ]);

    Organisateur::create([
        'user_id' => $organizer->id,
        'company' => 'Activity Org',
        'bio' => null,
        'verified' => true,
    ]);

    $category = Categorie::create([
        'nom' => 'Culture',
        'slug' => 'culture',
        'description' => 'Culture events',
        'actif' => true,
    ]);

    Evenement::create([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $category->id,
        'titre' => 'Event pending',
        'description' => 'desc',
        'date_debut' => now()->addDay(),
        'date_fin' => now()->addDays(2),
        'lieu' => 'Lieu',
        'ville' => 'Casablanca',
        'adresse' => 'Adresse',
        'capacite' => 100,
        'prix' => 120,
        'statut' => 'planifie',
    ]);

    $space = Space::create([
        'organisateur_id' => $organizer->id,
        'title' => 'Espace Premium',
        'description' => 'desc',
        'type' => 'conference',
        'capacite' => 150,
        'superficie' => 220,
        'adresse' => 'Adresse',
        'city' => 'Rabat',
        'price_per_day' => 1800,
        'statut' => 'disponible',
    ]);

    ReservationEspace::create([
        'user_id' => $client->id,
        'espace_id' => $space->id,
        'reference' => 'RES-ACT-01',
        'date_debut' => now()->toDateString(),
        'date_fin' => now()->addDay()->toDateString(),
        'heure_debut' => '09:00:00',
        'heure_fin' => '18:00:00',
        'montant_total' => 2000,
        'statut' => 'en_attente',
    ]);

    Sanctum::actingAs($admin);

    $response = getJson('/api/admin/activity-feed');

    $response->assertOk();

    $actions = collect($response->json('data'))->pluck('action')->implode(' | ');

    expect($actions)->toContain('Événement en attente : Event pending');
    expect($actions)->toContain('Réservation d\'espace "Espace Premium" par Client Test');
});
