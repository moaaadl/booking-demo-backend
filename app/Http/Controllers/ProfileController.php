<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => trim(($user->prenom ?? '') . ' ' . ($user->nom ?? '')),
                'email' => $user->email,
                'phone' => $user->telephone,
                'avatar' => $user->avatar,
                'avatar_url' => $user->avatar 
                    ? (str_starts_with($user->avatar, 'http') ? $user->avatar : asset('storage/' . $user->avatar)) 
                    : null,
                'notifications' => $user->notifications ?? [
                    'reminders' => true,
                    'newEvents' => true,
                    'promotions' => false,
                ],
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        // Split name into prenom and nom
        $nameParts = explode(' ', $data['name'], 2);
        $prenom = $nameParts[0];
        $nom = $nameParts[1] ?? '';

        $user->update([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $data['email'],
            'telephone' => $data['phone'] ?? $user->telephone,
            'avatar' => $data['avatar'] ?? $user->avatar,
        ]);

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => [
                'id' => $user->id,
                'name' => trim($prenom . ' ' . $nom),
                'email' => $user->email,
                'phone' => $user->telephone,
                'avatar' => $user->avatar,
                'avatar_url' => $user->avatar 
                    ? (str_starts_with($user->avatar, 'http') ? $user->avatar : asset('storage/' . $user->avatar)) 
                    : null,
                'notifications' => $user->notifications ?? [
                    'reminders' => true,
                    'newEvents' => true,
                    'promotions' => false,
                ],
            ],
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        // Using mot_de_passe because that's the column name in DB
        if (!Hash::check($request->current_password, $user->mot_de_passe)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 422);
        }

        $user->update([
            'mot_de_passe' => $request->password,
        ]);

        return response()->json([
            'message' => 'Mot de passe mis à jour avec succès.',
        ]);
    }

    public function updateNotifications(Request $request): JsonResponse
    {
        $request->validate([
            'reminders' => ['required', 'boolean'],
            'newEvents' => ['required', 'boolean'],
            'promotions' => ['required', 'boolean'],
        ]);

        $user = $request->user();

        $user->update([
            'notifications' => [
                'reminders' => $request->boolean('reminders'),
                'newEvents' => $request->boolean('newEvents'),
                'promotions' => $request->boolean('promotions'),
            ],
        ]);

        return response()->json([
            'message' => 'Préférences de notifications mises à jour.',
            'notifications' => $user->notifications,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Revoke all tokens for Sanctum to log them out
        $user->tokens()->delete();

        // Soft delete the user
        $user->delete();

        return response()->json([
            'message' => 'Compte supprimé avec succès.',
        ]);
    }
}
