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
        $this->call([
            RoleTestSeeder::class,
            EventFrontendSeeder::class,
            EvenementLocationSeeder::class,
            SpaceAmenitiesSeeder::class,
            ReservationSeeder::class,
        ]);

        $this->call([
            RoleTestSeeder::class,
            EventFrontendSeeder::class,
            SpaceAmenitiesSeeder::class,
            EvenementLocationSeeder::class,
        ]);
    }
}
