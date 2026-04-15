<?php

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\Organisateur;
use App\Models\PaiementEvenement;
use App\Models\ReservationEspace;
use App\Models\ReservationTicket;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Stripe\PaymentIntent;

use function Pest\Laravel\postJson;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

// Helper function to create event with required fields
function createEventWithCategory($organizer, $attributes = [])
{
    $categorie = Categorie::firstOrCreate(
        ['nom' => 'Concert'],
        [
            'slug' => 'concert',
            'description' => 'Concert events',
            'actif' => true,
        ]
    );

    return Evenement::create(array_merge([
        'organisateur_id' => $organizer->id,
        'categorie_id' => $categorie->id,
        'titre' => 'Concert Test',
        'description' => 'Test concert',
        'date_debut' => now()->addDays(5),
        'date_fin' => now()->addDays(5),
        'lieu' => 'Main Hall',
        'ville' => 'Casablanca',
        'capacite' => 500,
        'prix' => 150,
        'statut' => 'planifie',
    ], $attributes));
}

// ─────────────────────────────────────────────────────────────────────────
// EVENT RESERVATION TESTS
// ─────────────────────────────────────────────────────────────────────────

describe('Stripe Payment Intent - Event Reservation', function () {
    it('creates a stripe payment intent for event reservation', function () {
        $user = User::factory()->create(['role' => 'client']);
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        // Create reservation
        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-001',
            'nb_tickets' => 2,
            'montant_total' => 300,
            'statut' => 'en_attente',
        ]);

        PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 300,
            'methode' => 'stripe',
            'statut' => 'en_attente',
        ]);

        Sanctum::actingAs($user);

        $response = postJson('/api/payment/intent', [
            'reservation_id' => $reservation->id,
            'type' => 'event',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'client_secret',
                'payment_intent_id',
                'amount',
            ])
            ->assertJsonPath('amount', 300);

        expect($response->json('payment_intent_id'))->toMatch('/^pi_/');
    });

    it('prevents unauthorized users from creating payment intent', function () {
        $user1 = User::factory()->create(['role' => 'client']);
        $user2 = User::factory()->create(['role' => 'client']);
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        // User1 creates reservation
        $reservation = ReservationTicket::create([
            'user_id' => $user1->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-002',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'en_attente',
        ]);

        PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'en_attente',
        ]);

        // User2 tries to create payment intent for user1's reservation
        Sanctum::actingAs($user2);

        $response = postJson('/api/payment/intent', [
            'reservation_id' => $reservation->id,
            'type' => 'event',
        ]);

        $response->assertForbidden();
    });

    it('validates required fields for payment intent', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = postJson('/api/payment/intent', [
            'reservation_id' => 999,
            'type' => 'invalid_type',
        ]);

        $response->assertUnprocessable();
    });
});

describe('Stripe Payment Confirmation - Event Reservation', function () {
    it('confirms stripe payment for event reservation', function () {
        $user = User::factory()->create(['role' => 'client']);
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-003',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'en_attente',
        ]);

        $paiement = PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'en_attente',
            'stripe_payment_intent_id' => 'pi_test_succeeded',
        ]);

        Sanctum::actingAs($user);

        // Mock Stripe PaymentIntent::retrieve to return succeeded status
        $this->mock('Stripe\PaymentIntent', function ($mock) {
            $mock->shouldReceive('retrieve')
                ->andReturn((object) [
                    'id' => 'pi_test_succeeded',
                    'status' => 'succeeded',
                    'client_secret' => 'test_secret',
                ]);
        });

        $response = postJson('/api/payment/confirm-stripe', [
            'payment_intent_id' => 'pi_test_succeeded',
            'reservation_id' => $reservation->id,
            'type' => 'event',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success');

        // Verify reservation status updated
        expect($reservation->fresh()->statut)->toBe('confirme');

        // Verify payment status updated
        expect($paiement->fresh()->statut)->toBe('paye');
    });

    it('handles pending payment intent status', function () {
        $user = User::factory()->create();
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-004',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'en_attente',
        ]);

        PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'en_attente',
            'stripe_payment_intent_id' => 'pi_test_pending',
        ]);

        Sanctum::actingAs($user);

        \Stripe\PaymentIntent::shouldReceive('retrieve')
            ->andReturn((object) [
                'id' => 'pi_test_pending',
                'status' => 'processing',
                'client_secret' => 'test_secret',
            ]);

        $response = postJson('/api/payment/confirm-stripe', [
            'payment_intent_id' => 'pi_test_pending',
            'reservation_id' => $reservation->id,
            'type' => 'event',
        ]);

        $response->assertJsonPath('status', 'pending');
    });
});

// ─────────────────────────────────────────────────────────────────────────
// SPACE RESERVATION TESTS
// ─────────────────────────────────────────────────────────────────────────

describe('Stripe Payment Intent - Space Reservation', function () {
    it('creates a stripe payment intent for space reservation', function () {
        $user = User::factory()->create(['role' => 'client']);
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Space Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $space = Space::create([
            'organisateur_id' => $organizer->id,
            'title' => 'Salle de Conférence',
            'description' => 'Salle premium',
            'type' => 'conference',
            'capacite' => 100,
            'superficie' => 200,
            'adresse' => 'Rue Test',
            'city' => 'Rabat',
            'price_per_day' => 500,
            'statut' => 'disponible',
        ]);

        $reservation = ReservationEspace::create([
            'user_id' => $user->id,
            'espace_id' => $space->id,
            'reference' => 'RES-SPACE-001',
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(2)->toDateString(),
            'heure_debut' => '09:00:00',
            'heure_fin' => '18:00:00',
            'montant_total' => 1000,
            'statut' => 'en_attente',
        ]);

        Sanctum::actingAs($user);

        $response = postJson('/api/payment/intent', [
            'reservation_id' => $reservation->id,
            'type' => 'space',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'client_secret',
                'payment_intent_id',
                'amount',
            ])
            ->assertJsonPath('amount', 1000);
    });
});

// ─────────────────────────────────────────────────────────────────────────
// WEBHOOK TESTS
// ─────────────────────────────────────────────────────────────────────────

describe('Stripe Webhook Handling', function () {
    it('handles payment_intent.succeeded webhook for event', function () {
        $user = User::factory()->create();
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-005',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'en_attente',
        ]);

        $paiement = PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'en_attente',
            'stripe_payment_intent_id' => 'pi_webhook_test_001',
        ]);

        $data = [
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_webhook_test_001',
                    'status' => 'succeeded',
                ],
            ],
        ];

        $payload = json_encode($data);
        $signature = hash_hmac('sha256', $payload, config('services.stripe.webhook_secret'));

        // Mock Stripe webhook verification
        $this->mock(\Stripe\Webhook::class, function ($mock) use ($data) {
            $mock->shouldReceive('constructEvent')
                ->andReturn((object) $data);
        });

        $this->postJson('/api/payment/webhook', $data, [
            'Stripe-Signature' => 'v1,t='.time().',v1='.$signature,
        ])->assertOk();

        // Verify payment was marked as paid
        expect($paiement->fresh()->statut)->toBe('paye');

        // Verify reservation was confirmed
        expect($reservation->fresh()->statut)->toBe('confirme');
    });

    it('handles payment_intent.payment_failed webhook', function () {
        $user = User::factory()->create();
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-006',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'en_attente',
        ]);

        $paiement = PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'en_attente',
            'stripe_payment_intent_id' => 'pi_webhook_test_002',
        ]);

        $data = [
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'pi_webhook_test_002',
                    'status' => 'requires_payment_method',
                ],
            ],
        ];

        $payload = json_encode($data);
        $signature = hash_hmac('sha256', $payload, config('services.stripe.webhook_secret'));

        // Mock Stripe webhook verification
        $this->mock(\Stripe\Webhook::class, function ($mock) use ($data) {
            $mock->shouldReceive('constructEvent')
                ->andReturn((object) $data);
        });

        $this->postJson('/api/payment/webhook', $data, [
            'Stripe-Signature' => 'v1,t='.time().',v1='.$signature,
        ])->assertOk();

        // Verify payment was marked as failed
        expect($paiement->fresh()->statut)->toBe('echoue');
    });

    it('rejects webhook with invalid signature', function () {
        $payload = json_encode(['type' => 'payment_intent.succeeded']);

        $this->post('/api/payment/webhook', [], [
            'Stripe-Signature' => 'v1,t='.time().',v1=invalid_signature',
            'Content-Type' => 'application/json',
        ])->assertStatus(400);
    });
});

// ─────────────────────────────────────────────────────────────────────────
// EDGE CASES & ERROR HANDLING
// ─────────────────────────────────────────────────────────────────────────

describe('Error Handling', function () {
    it('handles non-existent reservation gracefully', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = postJson('/api/payment/intent', [
            'reservation_id' => 999999,
            'type' => 'event',
        ]);

        $response->assertNotFound();
    });

    it('prevents duplicate payment confirmation', function () {
        $user = User::factory()->create();
        $organizer = User::factory()->create(['role' => 'organisateur']);

        Organisateur::create([
            'user_id' => $organizer->id,
            'company' => 'Test Org',
            'bio' => 'Test',
            'verified' => true,
        ]);

        $event = createEventWithCategory($organizer);

        $reservation = ReservationTicket::create([
            'user_id' => $user->id,
            'evenement_id' => $event->id,
            'reference' => 'RES-TEST-007',
            'nb_tickets' => 1,
            'montant_total' => 150,
            'statut' => 'confirme', // Already confirmed
        ]);

        PaiementEvenement::create([
            'reservation_id' => $reservation->id,
            'montant' => 150,
            'methode' => 'stripe',
            'statut' => 'paye',
            'stripe_payment_intent_id' => 'pi_test_duplicate',
        ]);

        Sanctum::actingAs($user);

        \Stripe\PaymentIntent::shouldReceive('retrieve')
            ->andReturn((object) [
                'id' => 'pi_test_duplicate',
                'status' => 'succeeded',
            ]);

        $response = postJson('/api/payment/confirm-stripe', [
            'payment_intent_id' => 'pi_test_duplicate',
            'reservation_id' => $reservation->id,
            'type' => 'event',
        ]);

        $response->assertOk();
        // Should remain confirmed (idempotent)
        expect($reservation->fresh()->statut)->toBe('confirme');
    });
});
