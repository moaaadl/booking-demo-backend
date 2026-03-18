<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'mot_de_passe' => ['nullable', 'string', 'min:8'],
        ]);

        $plainPassword = $data['password'] ?? $data['mot_de_passe'] ?? null;

        if (! $plainPassword) {
            return response()->json([
                'message' => 'Le champ password ou mot_de_passe est obligatoire.',
            ], 422);
        }

        $parts = preg_split('/\s+/', trim($data['name']), 2);
        $nom = $parts[0] ?? $data['name'];
        $prenom = $parts[1] ?? '';

        $user = User::create([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $data['email'],
            'mot_de_passe' => Hash::make($plainPassword),
            'role' => 'client',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['nullable', 'string'],
            'mot_de_passe' => ['nullable', 'string'],
        ]);

        $plainPassword = $data['password'] ?? $data['mot_de_passe'] ?? null;

        if (! $plainPassword) {
            return response()->json([
                'message' => 'Le champ password ou mot_de_passe est obligatoire.',
            ], 422);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($plainPassword, $user->mot_de_passe)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        if (! $request->user()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
