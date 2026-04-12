<?php

use App\Models\Organisateur;
use App\Models\ReservationEspace;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

it('returns a space reservation detail for admin route', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $client = User::factory()->create([
        'role' => 'client',
    ]);

    Organisateur::create([
        'user_id' => $admin->id,
        'company' => 'Admin Spaces',
        'bio' => null,
        'verified' => true,
    ]);

    $space = Space::create([
        'organisateur_id' => $admin->id,
        'title' => 'Salle Premium',
        'description' => 'Description',
        'type' => 'conference',
        'capacite' => 120,
        'superficie' => 300,
        'adresse' => 'Rue 1',
        'city' => 'Casablanca',
        'price_per_day' => 1500,
        'statut' => 'disponible',
    ]);

    $reservation = ReservationEspace::create([
        'user_id' => $client->id,
        'espace_id' => $space->id,
        'reference' => 'RES-SPACE-001',
        'date_debut' => now()->toDateString(),
        'date_fin' => now()->addDays(2)->toDateString(),
        'heure_debut' => '09:00:00',
        'heure_fin' => '18:00:00',
        'montant_total' => 4520,
        'statut' => 'en_attente',
    ]);

    Sanctum::actingAs($admin);

    getJson('/api/admin/reservations/spaces/'.$reservation->id)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $reservation->id)
        ->assertJsonPath('data.espace', 'Salle Premium')
        ->assertJsonPath('data.client_email', $client->email)
        ->assertJsonPath('data.total_mad', 4520);
});
