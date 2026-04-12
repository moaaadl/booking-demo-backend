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

it('computes admin dashboard revenue and pending reports with valid statuses', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $organizer = User::factory()->create([
        'role' => 'organisateur',
    ]);

    Organisateur::create([
        'user_id' => $organizer->id,
        'company' => 'Metrics Org',
        'bio' => null,
        'verified' => true,
    ]);

    $category = Categorie::create([
        'nom' => 'Tech',
        'slug' => 'tech',
        'description' => 'Tech events',
        'actif' => true,
    ]);

    $signaledEvent = Evenement::create([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $category->id,
        'titre' => 'Signal event',
        'description' => 'desc',
        'date_debut' => now()->addDay(),
        'date_fin' => now()->addDays(2),
        'lieu' => 'A',
        'ville' => 'Casablanca',
        'adresse' => 'Addr',
        'capacite' => 50,
        'prix' => 100,
        'statut' => 'annule',
    ]);

    $reservation = ReservationTicket::create([
        'user_id' => User::factory()->create(['role' => 'client'])->id,
        'evenement_id' => $signaledEvent->id,
        'reference' => 'RES-METRIC-001',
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

    getJson('/api/admin/dashboard')
        ->assertOk()
        ->assertJsonPath('data.kpis.total_revenue.value', 300)
        ->assertJsonPath('data.kpis.pending_reports.value', 1);
});
