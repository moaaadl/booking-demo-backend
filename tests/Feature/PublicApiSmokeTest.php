<?php

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Organisateur;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns api version endpoint payload', function () {
    $this->getJson('/api/version')
        ->assertOk()
        ->assertJsonStructure(['laravel']);
});

it('returns events collection with normalized fields', function () {
    $organizerUser = User::factory()->create([
        'role' => 'organisateur',
    ]);

    Organisateur::create([
        'user_id' => $organizerUser->id,
        'company' => 'Event Lab',
        'bio' => 'Organizer profile',
        'verified' => true,
    ]);

    $category = Categorie::create([
        'nom' => 'Musique',
        'slug' => 'musique',
        'description' => 'Music events',
        'actif' => true,
    ]);

    $event = Evenement::create([
        'organisateur_id' => $organizerUser->id,
        'categorie_id' => $category->id,
        'titre' => 'Festival Test',
        'description' => 'Description',
        'date_debut' => now()->addDays(5),
        'date_fin' => now()->addDays(5)->addHours(3),
        'lieu' => 'Salle A',
        'ville' => 'Casablanca',
        'adresse' => 'Rue 123',
        'capacite' => 150,
        'prix' => 200,
        'statut' => 'planifie',
    ]);

    $response = $this->getJson('/api/events');

    $response
        ->assertOk()
        ->assertJsonFragment([
            'id' => $event->id,
            'title' => 'Festival Test',
            'city' => 'Casablanca',
            'status' => 'planifie',
        ]);

    expect($response->json('data.0.remaining_seats'))->toBe(150);
});

it('returns spaces collection with expected shape', function () {
    $organizerUser = User::factory()->create([
        'role' => 'organisateur',
    ]);

    Organisateur::create([
        'user_id' => $organizerUser->id,
        'company' => 'Space Host',
        'bio' => null,
        'verified' => true,
    ]);

    Space::create([
        'organisateur_id' => $organizerUser->id,
        'title' => 'Loft Centre Ville',
        'description' => 'Grand espace',
        'type' => 'loft',
        'capacite' => 80,
        'superficie' => 120,
        'adresse' => 'Avenue 10',
        'city' => 'Rabat',
        'price_per_day' => 1800,
        'statut' => 'disponible',
        'photos' => json_encode(['https://example.com/space.jpg']),
    ]);

    $this->getJson('/api/spaces')
        ->assertOk()
        ->assertJsonFragment([
            'title' => 'Loft Centre Ville',
            'city' => 'Rabat',
        ])
        ->assertJsonPath('data.0.cover_image', 'https://example.com/space.jpg');
});
