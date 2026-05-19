<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Vider la table d'abord
        DB::table('institutions')->truncate();

        $institutions = [
            ['nom' => 'Présidence de la République', 'sigle' => 'PR', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Vice-présidence de la République', 'sigle' => 'VPR', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Vice-présidence du Gouvernement', 'sigle' => 'VPG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Secrétariat Général du Gouvernement', 'sigle' => 'SGG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Assemblée Nationale', 'sigle' => 'AN', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Sénat', 'sigle' => 'SEN', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour Constitutionnelle', 'sigle' => 'CC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour de Cassation', 'sigle' => 'CAS', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour des Comptes', 'sigle' => 'CDC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil d\'État', 'sigle' => 'CE', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil Économique, Social, Environnemental et Culturel', 'sigle' => 'CESSEC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil National de la Communication', 'sigle' => 'CNC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Centre Gabonais des Élections', 'sigle' => 'CGE', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Journal Officiel de la République Gabonaise', 'sigle' => 'JORG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Parlement du Gabon', 'sigle' => 'PG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Gouvernement de la République Gabonaise', 'sigle' => 'GRG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Économie et des Finances', 'sigle' => 'MEF', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Budget et des Comptes publics', 'sigle' => 'MBCP', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Intérieur et de la Sécurité', 'sigle' => 'MIS', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Justice', 'sigle' => 'MJ', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Affaires étrangères', 'sigle' => 'MAE', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Défense nationale', 'sigle' => 'MDN', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Santé', 'sigle' => 'MS', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Éducation nationale', 'sigle' => 'MEN', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Enseignement supérieur', 'sigle' => 'MES', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Formation professionnelle', 'sigle' => 'MFP', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Affaires sociales', 'sigle' => 'MAS', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Femme et de la Famille', 'sigle' => 'MFF', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Agriculture', 'sigle' => 'MA', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Élevage', 'sigle' => 'MEL', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Pêche et de la Mer', 'sigle' => 'MPM', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Pétrole et du Gaz', 'sigle' => 'MPG', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Mines', 'sigle' => 'MM', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Industrie', 'sigle' => 'MI', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Commerce', 'sigle' => 'MC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des PME', 'sigle' => 'MPME', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Environnement et du Climat', 'sigle' => 'MEC', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Eaux et Forêts', 'sigle' => 'MEF2', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Énergie et des Ressources hydrauliques', 'sigle' => 'MERH', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Transports', 'sigle' => 'MT', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Travaux publics et des Infrastructures', 'sigle' => 'MTPI', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Urbanisme et de l\'Habitat', 'sigle' => 'MUH', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Communication et des Médias', 'sigle' => 'MCM', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Culture et des Arts', 'sigle' => 'MCA', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Jeunesse et des Sports', 'sigle' => 'MJS', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Tourisme', 'sigle' => 'MTour', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Réforme et des Relations avec les Institutions', 'sigle' => 'MRRI', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('institutions')->insert($institutions);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('institutions')->truncate();
    }
};

