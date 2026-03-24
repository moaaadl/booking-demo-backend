<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'nom' => 'User',
            'prenom' => 'Test',
            'email' => 'moadlobi@gmail.com',
            'mot_de_passe' => Hash::make('password'),
            'role' => 'client',
        ]);

        $this->call([
            RoleTestSeeder::class,
            EventFrontendSeeder::class,
            SpaceAmenitiesSeeder::class,
            EvenementLocationSeeder::class,
        ]);
    }
}
