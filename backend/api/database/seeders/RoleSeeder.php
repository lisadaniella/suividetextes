<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate(['nom' => 'Admin'], ['description' => 'Administrateur système']);
        Role::firstOrCreate(['nom' => 'Manager'], ['description' => 'Gestionnaire d\'institution']);
        Role::firstOrCreate(['nom' => 'Agent'], ['description' => 'Agent de traitement']);
        Role::firstOrCreate(['nom' => 'Lecteur'], ['description' => 'Lecteur consultatif']);
    }
}
