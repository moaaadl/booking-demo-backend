<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     *
     * Socialite builds the Google URL with your client_id, redirect_uri, and scopes.
     * We use stateless() because this is an API (no session needed).
     */
    public function redirect()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->stateless()->redirect();
    }

    /**
     * Handle the callback from Google after the user logs in.
     *
     * Flow:
     * 1. Get user info from Google (name, email, avatar, id)
     * 2. Check if a user with this google_id or email already exists
     * 3. If yes → update their google_id and avatar
     * 4. If no → create a new user with role 'client'
     * 5. Generate a Sanctum token
     * 6. Redirect to frontend with token + user info in the URL
     */
    public function callback()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');
        $googleUser = $driver->stateless()->user();

        $user = User::where('google_id', $googleUser->getId())
                    ->orWhere('email', $googleUser->getEmail())
                    ->first();

        if ($user) {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        } else {
            $nameParts = preg_split('/\s+/', trim($googleUser->getName()), 2);

            $user = User::create([
                'nom' => $nameParts[0] ?? $googleUser->getName(),
                'prenom' => $nameParts[1] ?? '',
                'email' => $googleUser->getEmail(),
                'mot_de_passe' => Hash::make(Str::random(24)),
                'role' => 'client',
                'avatar' => $googleUser->getAvatar(),
                'google_id' => $googleUser->getId(),
            ]);
        }

        $token = $user->createToken('google_auth_token')->plainTextToken;

        $userData = json_encode([
            'id' => $user->id,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'email' => $user->email,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ]);

        $frontendUrl = 'http://localhost:5173/auth/google/callback';

        return redirect($frontendUrl . '?token=' . $token . '&user=' . urlencode($userData));
    }
}
