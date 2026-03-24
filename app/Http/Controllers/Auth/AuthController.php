<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Le champ password est obligatoire.',
        ]);

        // Split name into prenom and nom (approximative)
        $nameParts = explode(' ', $data['name'], 2);
        $prenom = $nameParts[0];
        $nom = $nameParts[1] ?? '';

        $user = User::create([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $data['email'],
            'mot_de_passe' => $data['password'],
            'role' => 'client',
        ]);

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string']
        ], [
            'password.required' => 'Le champ password est obligatoire.',
        ]);

        $user = User::where('email', $data['email'])->first();

        // Using mot_de_passe because that's the column name in DB
        if (! $user || ! Hash::check($data['password'], $user->mot_de_passe)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return response()->json([
            'message' => 'Login successful.',
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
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
