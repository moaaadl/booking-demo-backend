<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;

class AdminProfileController extends Controller
{
    /**
     * Get admin profile and system stats.
     */
    public function getProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        // Optional stats calculation
        $utilisateursCount = User::count();
        $evenementsCount = Evenement::count();
        // Mock revenue or sum from ReservationTicket
        $revenue = ReservationTicket::where('statut', 'confirme')->sum('prix_total');

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
                ],
                'stats' => [
                    'utilisateurs' => $utilisateursCount,
                    'evenements' => $evenementsCount,
                    'revenue' => $revenue,
                ],
            ],
        ], 200);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();

        if ($request->hasFile('avatar')) {
            $result = cloudinary()->uploadApi()->upload(
                $request->file('avatar')->getRealPath(),
                ['folder' => 'eventify/avatars']
            );
            $user->avatar = $result['secure_url'];
            $user->save();
        }

        return response()->json([
            'success' => true,
            'avatar' => $user->avatar,
            'message' => 'Image de profil mise à jour avec succès.',
        ], 200);
    }

    /**
     * Update admin profile details.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$request->user()->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $user = $request->user();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil mis à jour avec succès.',
            'user' => $user,
        ], 200);
    }

    /**
     * Update admin password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 403);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès.',
        ], 200);
    }

    /**
     * Export system logs (mocked for now).
     */
    public function exportLogs()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="system_logs.csv"',
        ];

        return Response::stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Action', 'Utilisateur', 'IP']);
            fputcsv($handle, [now()->toDateTimeString(), 'Export logs', 'Admin', '127.0.0.1']);
            fclose($handle);
        }, 200, $headers);
    }
}
