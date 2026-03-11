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
            ['nom' => 'Présidence de la République', 'sigle' => 'PR', 'matricule' => 'PR-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Vice-présidence de la République', 'sigle' => 'VPR', 'matricule' => 'VPR-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Vice-présidence du Gouvernement', 'sigle' => 'VPG', 'matricule' => 'VPG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Secrétariat Général du Gouvernement', 'sigle' => 'SGG', 'matricule' => 'SGG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Assemblée Nationale', 'sigle' => 'AN', 'matricule' => 'AN-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Sénat', 'sigle' => 'SEN', 'matricule' => 'SEN-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour Constitutionnelle', 'sigle' => 'CC', 'matricule' => 'CC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour de Cassation', 'sigle' => 'CAS', 'matricule' => 'CAS-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Cour des Comptes', 'sigle' => 'CDC', 'matricule' => 'CDC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil d\'État', 'sigle' => 'CE', 'matricule' => 'CE-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil Économique, Social, Environnemental et Culturel', 'sigle' => 'CESSEC', 'matricule' => 'CESSEC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Conseil National de la Communication', 'sigle' => 'CNC', 'matricule' => 'CNC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Centre Gabonais des Élections', 'sigle' => 'CGE', 'matricule' => 'CGE-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Journal Officiel de la République Gabonaise', 'sigle' => 'JORG', 'matricule' => 'JORG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Parlement du Gabon', 'sigle' => 'PG', 'matricule' => 'PG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Gouvernement de la République Gabonaise', 'sigle' => 'GRG', 'matricule' => 'GRG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Économie et des Finances', 'sigle' => 'MEF', 'matricule' => 'MEF-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Budget et des Comptes publics', 'sigle' => 'MBCP', 'matricule' => 'MBCP-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Intérieur et de la Sécurité', 'sigle' => 'MIS', 'matricule' => 'MIS-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Justice', 'sigle' => 'MJ', 'matricule' => 'MJ-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Affaires étrangères', 'sigle' => 'MAE', 'matricule' => 'MAE-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Défense nationale', 'sigle' => 'MDN', 'matricule' => 'MDN-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Santé', 'sigle' => 'MS', 'matricule' => 'MS-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Éducation nationale', 'sigle' => 'MEN', 'matricule' => 'MEN-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Enseignement supérieur', 'sigle' => 'MES', 'matricule' => 'MES-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Formation professionnelle', 'sigle' => 'MFP', 'matricule' => 'MFP-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Affaires sociales', 'sigle' => 'MAS', 'matricule' => 'MAS-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Femme et de la Famille', 'sigle' => 'MFF', 'matricule' => 'MFF-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Agriculture', 'sigle' => 'MA', 'matricule' => 'MA-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Élevage', 'sigle' => 'MEL', 'matricule' => 'MEL-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Pêche et de la Mer', 'sigle' => 'MPM', 'matricule' => 'MPM-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Pétrole et du Gaz', 'sigle' => 'MPG', 'matricule' => 'MPG-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Mines', 'sigle' => 'MM', 'matricule' => 'MM-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Industrie', 'sigle' => 'MI', 'matricule' => 'MI-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Commerce', 'sigle' => 'MC', 'matricule' => 'MC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des PME', 'sigle' => 'MPME', 'matricule' => 'MPME-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Environnement et du Climat', 'sigle' => 'MEC', 'matricule' => 'MEC-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Eaux et Forêts', 'sigle' => 'MEF2', 'matricule' => 'MEF2-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Énergie et des Ressources hydrauliques', 'sigle' => 'MERH', 'matricule' => 'MERH-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Transports', 'sigle' => 'MT', 'matricule' => 'MT-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère des Travaux publics et des Infrastructures', 'sigle' => 'MTPI', 'matricule' => 'MTPI-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de l\'Urbanisme et de l\'Habitat', 'sigle' => 'MUH', 'matricule' => 'MUH-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Communication et des Médias', 'sigle' => 'MCM', 'matricule' => 'MCM-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Culture et des Arts', 'sigle' => 'MCA', 'matricule' => 'MCA-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Jeunesse et des Sports', 'sigle' => 'MJS', 'matricule' => 'MJS-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère du Tourisme', 'sigle' => 'MTour', 'matricule' => 'MTour-001', 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Ministère de la Réforme des Institutions et des Relations avec les Institutions', 'sigle' => 'MRIRI', 'matricule' => 'MRIRI-001', 'created_at' => now(), 'updated_at' => now()],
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
