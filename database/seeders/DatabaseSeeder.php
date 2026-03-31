<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
<<<<<<< HEAD
        // User::factory(10)->create();

        User::factory()->create([
            'nom' => 'User',
            'prenom' => 'Test',
            'email' => 'moadlobi@gmail.com',
            'mot_de_passe' => Hash::make('password'),
            'role' => 'client',
=======
        $this->call([
            RoleTestSeeder::class,
            EventFrontendSeeder::class,
            EvenementLocationSeeder::class,
            SpaceAmenitiesSeeder::class,
            ReservationSeeder::class,
>>>>>>> 004f5f58e2647f8d6f5ea0d85a240422896b744f
        ]);

        $this->call([
            RoleTestSeeder::class,
            EventFrontendSeeder::class,
            SpaceAmenitiesSeeder::class,
            EvenementLocationSeeder::class,
        ]);
    }
}
