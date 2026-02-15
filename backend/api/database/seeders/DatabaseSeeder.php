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
        // Exécuter les seeders dans le bon ordre
        $this->call([
            RoleSeeder::class,
            InstitutionSeeder::class,
            UserSeeder::class,
            InstitutionSupraAdminSeeder::class,
        ]);
    }
}
