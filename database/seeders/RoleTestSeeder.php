<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RoleTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@eventify.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        $organizer = User::firstOrCreate(
            ['email' => 'organisateur@eventify.com'],
            [
                'name' => 'Event Manager',
                'password' => Hash::make('password123'),
                'role' => 'organisateur',
            ]
        );

        // Crée automatiquement l'entrée dans la table 'organisateurs' via la relation
        DB::table('organisateurs')->updateOrInsert(
            ['user_id' => $organizer->id],
            ['company' => 'Eventify Corp', 'verified' => true]
        );

        User::firstOrCreate(
            ['email' => 'client@eventify.com'],
            [
                'name' => 'Happy Client',
                'password' => Hash::make('password123'),
                'role' => 'client',
            ]
        );
    }
}
