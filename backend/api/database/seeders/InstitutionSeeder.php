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
        Institution::firstOrCreate(['sigle' => 'MI'], ['nom' => 'Ministère de l\'Intérieur','matricule' => 'MI-001']);
        Institution::firstOrCreate(['sigle' => 'MJ'], ['nom' => 'Ministère de la Justice','matricule' => 'MJ-001']);
        Institution::firstOrCreate(['sigle' => 'MF'], ['nom' => 'Ministère des Finances','matricule' => 'MF-001']);
        Institution::firstOrCreate(['sigle' => 'ME'], ['nom' => 'Ministère de l\'Éducation','matricule' => 'ME-001']);
        Institution::firstOrCreate(['sigle' => 'MS'], ['nom' => 'Ministère de la Santé','matricule' => 'MS-001']);
    }
}
