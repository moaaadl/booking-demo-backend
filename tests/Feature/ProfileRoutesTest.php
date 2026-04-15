<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(RefreshDatabase::class);

it('changes password via profile route', function () {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ]);

    Sanctum::actingAs($user);

    postJson('/api/change-password', [
        'current_password' => 'OldPassword123!',
        'new_password' => 'NewPassword123!',
        'new_password_confirmation' => 'NewPassword123!',
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Mot de passe mis à jour avec succès.');

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
});

it('updates notification preferences on profile route', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    putJson('/api/profile/notifications', [
        'reminders' => false,
        'newEvents' => true,
        'promotions' => true,
    ])
        ->assertOk()
        ->assertJsonPath('notifications.reminders', false)
        ->assertJsonPath('notifications.newEvents', true)
        ->assertJsonPath('notifications.promotions', true);
});

it('deletes the authenticated user account', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    deleteJson('/api/user')
        ->assertOk()
        ->assertJsonPath('message', 'Compte supprimé avec succès.');

    expect(User::whereKey($user->id)->exists())->toBeFalse();
});
