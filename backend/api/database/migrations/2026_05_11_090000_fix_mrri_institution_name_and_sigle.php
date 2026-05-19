<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Correction du nom et du sigle du MRRI.
 * Ancien nom : "Ministère de la Réforme des Institutions et des Relations avec les Institutions"
 * Ancien sigle : MRIRI
 * Nouveau nom  : "Ministère de la Réforme et des Relations avec les Institutions"
 * Nouveau sigle : MRRI
 *
 * Met également à jour le nom de l'étape du circuit loi qui référence cette institution.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Corriger le nom et le sigle de l'institution en base
        DB::table('institutions')
            ->where('sigle', 'MRIRI')
            ->update([
                'nom'        => 'Ministère de la Réforme et des Relations avec les Institutions',
                'sigle'      => 'MRRI',
                'updated_at' => now(),
            ]);

        // Sécurité : si l'enregistrement existe déjà avec le bon sigle (re-run), on met juste à jour le nom
        DB::table('institutions')
            ->where('sigle', 'MRRI')
            ->whereNot('nom', 'Ministère de la Réforme et des Relations avec les Institutions')
            ->update([
                'nom'        => 'Ministère de la Réforme et des Relations avec les Institutions',
                'updated_at' => now(),
            ]);

        // 2. Corriger le nom de l'étape du circuit loi qui affiche l'ancien libellé
        DB::table('etapes_circuits')
            ->where('nom', 'Réception — Minist. de la Réforme')
            ->update([
                'nom'         => 'Réception — MRRI',
                'description' => 'Réception de la Proposition de loi par le Ministère de la Réforme et des Relations avec les Institutions (MRRI). Transmission au Ministère concerné par la question.',
                'updated_at'  => now(),
            ]);
    }

    public function down(): void
    {
        // Restaure l'ancien nom et sigle (incorrect)
        DB::table('institutions')
            ->where('sigle', 'MRRI')
            ->update([
                'nom'        => 'Ministère de la Réforme des Institutions et des Relations avec les Institutions',
                'sigle'      => 'MRIRI',
                'updated_at' => now(),
            ]);

        DB::table('etapes_circuits')
            ->where('nom', 'Réception — MRRI')
            ->update([
                'nom'         => 'Réception — Minist. de la Réforme',
                'description' => 'Réception de la Proposition de loi par le Ministère de la Réforme des Institutions et des Relations avec les Institutions. Transmission au Ministère concerné par la question.',
                'updated_at'  => now(),
            ]);
    }
};
