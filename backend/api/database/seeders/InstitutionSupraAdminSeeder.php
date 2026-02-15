<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\InstitutionSupraAdmin;
use App\Models\User;
use Illuminate\Database\Seeder;

class InstitutionSupraAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pour chaque institution, créer un supra-admin unique
        $institutions = Institution::all();

        foreach ($institutions as $institution) {
            // Vérifier s'il existe déjà un supra-admin
            $existing = InstitutionSupraAdmin::where('institution_id', $institution->id)->first();
            if ($existing) {
                continue; // Passer si déjà présent
            }

            // Créer un utilisateur supra-admin pour l'institution
            $supraUser = User::firstOrCreate(
                ['email' => 'supra-admin-' . $institution->id . '@' . strtolower($institution->sigle) . '.gouv'],
                [
                    'nom' => 'Admin',
                    'prenom' => $institution->nom,
                    'password' => 'password123',
                    'institution_id' => $institution->id,
                    'is_supra_admin' => true,
                ]
            );

            // Créer l'enregistrement supra-admin
            InstitutionSupraAdmin::firstOrCreate(
                ['institution_id' => $institution->id],
                [
                    'user_id' => $supraUser->id,
                    'promoted_by' => null,
                ]
            );
        }
    }
}
