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
            ['nom' => 'Présidence de la République', 'sigle' => 'PR'],
            ['nom' => 'Assemblée Nationale', 'sigle' => 'AN'],
            ['nom' => 'Ministère de l\'Intérieur et de la Sécurité', 'sigle' => 'MIS'],
            ['nom' => 'Ministère de la Justice', 'sigle' => 'MJ'],
            ['nom' => 'Ministère de l\'Économie et des Finances', 'sigle' => 'MEF'],
            ['nom' => 'Ministère des Affaires étrangères', 'sigle' => 'MAE'],
            // Institutions constitutionnelles supplémentaires
            ['nom' => 'Sénat', 'sigle' => 'SEN'],
            ['nom' => 'Cour Constitutionnelle', 'sigle' => 'CC'],
        ];

        foreach ($institutions as $institution) {
            Institution::firstOrCreate(
                ['sigle' => $institution['sigle']],
                $institution
            );
        }
    }
}

