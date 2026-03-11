<?php

namespace Database\Seeders;

use App\Models\Institution;
use Illuminate\Database\Seeder;

class InstitutionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $institutions = [
            // Institutions principales
            ['nom' => 'Présidence de la République', 'sigle' => 'PR', 'matricule' => 'PR-001'],
            ['nom' => 'Assemblée Nationale', 'sigle' => 'AN', 'matricule' => 'AN-001'],
            ['nom' => 'Ministère de l\'Intérieur et de la Sécurité', 'sigle' => 'MIS', 'matricule' => 'MIS-001'],
            ['nom' => 'Ministère de la Justice', 'sigle' => 'MJ', 'matricule' => 'MJ-001'],
            ['nom' => 'Ministère de l\'Économie et des Finances', 'sigle' => 'MEF', 'matricule' => 'MEF-001'],
            ['nom' => 'Ministère des Affaires étrangères', 'sigle' => 'MAE', 'matricule' => 'MAE-001'],
            // Institutions constitutionnelles supplémentaires
            ['nom' => 'Sénat', 'sigle' => 'SEN', 'matricule' => 'SEN-001'],
            ['nom' => 'Cour Constitutionnelle', 'sigle' => 'CC', 'matricule' => 'CC-001'],
        ];

        foreach ($institutions as $institution) {
            Institution::firstOrCreate(
                ['sigle' => $institution['sigle']],
                $institution
            );
        }
    }
}
