<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Institution;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer les roles et institutions
        $adminRole = Role::firstWhere('nom', 'Admin');
        $managerRole = Role::firstWhere('nom', 'Manager');
        $agentRole = Role::firstWhere('nom', 'Agent');

        $mi = Institution::firstWhere('sigle', 'MI');
        $mj = Institution::firstWhere('sigle', 'MJ');
        $mf = Institution::firstWhere('sigle', 'MF');

        // Admin système
        User::firstOrCreate([
            'email' => 'admin@example.com'
        ], [
            'nom' => 'Admin',
            'prenom' => 'Système',
            'password' => 'password123',
            'institution_id' => $mi->id ?? null,
            'role_id' => $adminRole->id ?? null
        ]);

        // Manager MI
        User::firstOrCreate([
            'email' => 'jean.dupont@mi.fr'
        ], [
            'nom' => 'Dupont',
            'prenom' => 'Jean',
            'password' => 'password123',
            'institution_id' => $mi->id ?? null,
            'role_id' => $managerRole->id ?? null
        ]);

        // Agent MJ
        User::firstOrCreate([
            'email' => 'marie.martin@mj.fr'
        ], [
            'nom' => 'Martin',
            'prenom' => 'Marie',
            'password' => 'password123',
            'institution_id' => $mj->id ?? null,
            'role_id' => $agentRole->id ?? null
        ]);

        // Agent MF
        User::firstOrCreate([
            'email' => 'pierre.bernard@mf.fr'
        ], [
            'nom' => 'Bernard',
            'prenom' => 'Pierre',
            'password' => 'password123',
            'institution_id' => $mf->id ?? null,
            'role_id' => $agentRole->id ?? null
        ]);

        // Supra-admin spécifique pour MI (démo)
        User::firstOrCreate([
            'email' => 'supra-admin-mi@mi.fr'
        ], [
            'nom' => 'Supra',
            'prenom' => 'Admin MI',
            'password' => 'password123',
            'institution_id' => $mi->id ?? null,
            'role_id' => $adminRole->id ?? null,
            'is_supra_admin' => true
        ]);

        // Supra-admin spécifique pour MJ (démo)
        User::firstOrCreate([
            'email' => 'supra-admin-mj@mj.fr'
        ], [
            'nom' => 'Supra',
            'prenom' => 'Admin MJ',
            'password' => 'password123',
            'institution_id' => $mj->id ?? null,
            'role_id' => $adminRole->id ?? null,
            'is_supra_admin' => true
        ]);
    }
}
