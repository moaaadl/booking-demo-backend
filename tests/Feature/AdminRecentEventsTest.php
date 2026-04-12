<?php

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Organisateur;
use App\Models\PaiementEvenement;
use App\Models\ReservationTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

it('returns recent events with modern status labels and paye revenue', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $organizer = User::factory()->create([
        'role' => 'organisateur',
    ]);

    $client = User::factory()->create([
        'role' => 'client',
    ]);

    Organisateur::create([
        'user_id' => $organizer->id,
        'company' => 'Recent Org',
        'bio' => null,
        'verified' => true,
    ]);

    $category = Categorie::create([
        'nom' => 'Music',
        'slug' => 'music',
        'description' => 'Music events',
        'actif' => true,
    ]);

    $event = Evenement::create([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $category->id,
        'titre' => 'Concert Moderne',
        'description' => 'desc',
        'date_debut' => now()->addDay(),
        'date_fin' => now()->addDays(2),
        'lieu' => 'Salle A',
        'ville' => 'Casablanca',
        'adresse' => 'Adresse A',
        'capacite' => 100,
        'prix' => 150,
        'statut' => 'en_cours',
    ]);

    $reservation = ReservationTicket::create([
        'user_id' => $client->id,
        'evenement_id' => $event->id,
        'reference' => 'RES-RECENT-001',
        'nb_tickets' => 2,
        'montant_total' => 300,
        'statut' => 'confirme',
    ]);

    PaiementEvenement::create([
        'reservation_id' => $reservation->id,
        'montant' => 300,
        'methode' => 'stripe',
        'statut' => 'paye',
    ]);

    Sanctum::actingAs($admin);

    getJson('/api/admin/recent-events')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Concert Moderne')
        ->assertJsonPath('data.0.status', 'En cours')
        ->assertJsonPath('data.0.revenue', 300)
        ->assertJsonPath('data.0.statut_raw', 'en_cours');
});
