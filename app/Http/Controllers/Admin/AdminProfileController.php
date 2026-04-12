<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\ReservationTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminProfileController extends Controller
{
    /**
     * Get the admin profile details and system statistics.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        // Calculate dynamic platform statistics
        $usersCount = User::count();
        $eventsCount = Evenement::count();
        // Calculate total confirmed/pending reservation revenue
        $revenue = ReservationTicket::whereIn('statut', ['confirme', 'en_attente'])->sum('montant_total');

        return response()->json([
            'success' => true,
            'data' => $user,
            'statistics' => [
                'users' => $usersCount,
                'events' => $eventsCount,
                'revenue' => $revenue,
            ]
        ], 200);
    }

    /**
     * Update admin profile details.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'];
        }
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil mis à jour avec succès',
            'data' => $user
        ], 200);
    }

    /**
     * Update admin password.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès',
        ], 200);
    }

    /**
     * Export dummy/simulated system logs for the admin.
     */
    public function exportLogs(Request $request): StreamedResponse
    {
        $filename = 'admin_system_logs_' . date('Y-m-d_His') . '.csv';

        // Simulated log data
        $logs = [
            ['Timestamp', 'Level', 'Action', 'User ID', 'IP Address'],
            [now()->subMinutes(5)->toISOString(), 'INFO', 'User Login Successful', $request->user()->id, $request->ip()],
            [now()->subHours(2)->toISOString(), 'INFO', 'System Settings Updated', $request->user()->id, $request->ip()],
            [now()->subDays(1)->toISOString(), 'WARNING', 'Failed Login Attempt', 'Unknown', '192.168.1.45'],
            [now()->subDays(2)->toISOString(), 'INFO', 'Database Backup Completed', 'System', '127.0.0.1'],
        ];

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel

            foreach ($logs as $row) {
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
