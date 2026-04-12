<?php

use App\Http\Middleware\CheckRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

it('registers a user and returns a sanctum token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('message', 'User registered successfully.')
        ->assertJsonPath('user.email', 'client@example.com');

    expect($response->json('token'))->not->toBeEmpty();

    $this->assertDatabaseHas('users', [
        'email' => 'client@example.com',
        'role' => 'client',
    ]);
});

it('logs a user in and returns token + profile', function () {
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => Hash::make('Password123!'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'Password123!',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Login successful.')
        ->assertJsonPath('user.email', 'login@example.com');

    expect($response->json('token'))->not->toBeEmpty();
});

it('rejects suspended users on login', function () {
    User::factory()->create([
        'email' => 'suspended@example.com',
        'password' => Hash::make('Password123!'),
        'is_suspended' => true,
    ]);

    $this->postJson('/api/login', [
        'email' => 'suspended@example.com',
        'password' => 'Password123!',
    ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account has been suspended. Please contact support.');
});

it('logs out authenticated users and revokes token', function () {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('auth_token')->plainTextToken;
    $tokenId = (int) explode('|', $plainTextToken)[0];

    $this
        ->withHeader('Authorization', 'Bearer '.$plainTextToken)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logout successful.');

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
});

it('check role middleware forbids wrong role', function () {
    $middleware = new CheckRole;
    $request = Request::create('/api/admin/dashboard', 'GET');
    $request->setUserResolver(fn () => User::factory()->make(['role' => 'client']));

    $response = $middleware->handle(
        $request,
        fn () => response()->json(['ok' => true], 200),
        'admin'
    );

    expect($response->getStatusCode())->toBe(403);
    expect($response->getContent())->toContain('Forbidden');
});

it('check role middleware allows matching role', function () {
    $middleware = new CheckRole;
    $request = Request::create('/api/admin/dashboard', 'GET');
    $request->setUserResolver(fn () => User::factory()->make(['role' => 'admin']));

    $response = $middleware->handle(
        $request,
        fn () => response()->json(['ok' => true], 200),
        'admin'
    );

    expect($response)->toBeInstanceOf(Response::class);
    expect($response->getStatusCode())->toBe(200);
});
