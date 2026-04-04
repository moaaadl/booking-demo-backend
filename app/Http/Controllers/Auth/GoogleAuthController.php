<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        // First, try to find the user by google_id
        $user = User::where('google_id', $googleUser->getId())->first();

        // If not found by google_id, try to find by email
        if (!$user) {
            $user = User::where('email', $googleUser->getEmail())->first();
        }

        if ($user) {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        } else {
            $nameParts = preg_split('/\s+/', trim($googleUser->getName()), 2);
            $prenom = $nameParts[0] ?? '';
            $nom = $nameParts[1] ?? '';

            $user = User::create([
                'prenom' => $prenom,
                'nom' => $nom,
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
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'avatar' => $user->avatar,
        ]);

        $code = Str::random(40);
        Cache::put('google_auth_'.$code, [
            'token' => $token,
            'user' => $userData
        ], now()->addMinutes(5));

        $baseFrontendUrl = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/');
        $callbackPath = '/auth/google/callback';

        return redirect($baseFrontendUrl . $callbackPath . '?code=' . $code);
    }

    /**
     * Verify the one-time code and exchange it for the actual token/user data.
     */
    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        
        $data = Cache::pull('google_auth_' . $request->code);
        
        if (!$data) {
            return response()->json(['message' => 'Invalid or expired code.'], 400);
        }

        return response()->json([
            'token' => $data['token'],
            'user' => json_decode($data['user'], true)
        ]);
    }
}
