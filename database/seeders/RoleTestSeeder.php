<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\User::firstOrCreate(
            ['email' => 'admin@eventify.com'],
            [
                'nom' => 'Admin',
                'prenom' => 'System',
                'mot_de_passe' => \Illuminate\Support\Facades\Hash::make('password123'),
                'role' => 'admin'
            ]
        );

        $organizer = \App\Models\User::firstOrCreate(
            ['email' => 'organisateur@eventify.com'],
            [
                'nom' => 'Manager',
                'prenom' => 'Event',
                'mot_de_passe' => \Illuminate\Support\Facades\Hash::make('password123'),
                'role' => 'organisateur'
            ]
        );

        // Crée automatiquement l'entrée dans la table 'organisateurs' via la relation
        \Illuminate\Support\Facades\DB::table('organisateurs')->updateOrInsert(
            ['user_id' => $organizer->id],
            ['company' => 'Eventify Corp', 'verified' => true]
        );

        \App\Models\User::firstOrCreate(
            ['email' => 'client@eventify.com'],
            [
                'nom' => 'Client',
                'prenom' => 'Happy',
                'mot_de_passe' => \Illuminate\Support\Facades\Hash::make('password123'),
                'role' => 'client'
            ]
        );
    }
}
