<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Circuit officiel — Ordonnances
 * Source : Décret N°00178/PR/MRICAAI du 12 juillet 2021 réglementant les procédures
 * d'Adoption, de Promulgation et de Publication des textes Législatifs et Réglementaires
 * en République Gabonaise (SOURCE DGRP).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // ── Circuit Ordonnance ─────────────────────────────────────────────────
        $circuitId = DB::table('circuits')->where('type_texte', 'ordonnance')->value('id');

        if (! $circuitId) {
            $circuitId = DB::table('circuits')->insertGetId([
                'nom'         => 'Circuit Ordonnance',
                'type_texte'  => 'ordonnance',
                'description' => 'Circuit d\'adoption, de promulgation et de publication des ordonnances — Décret N°00178/PR/MRICAAI du 12 juillet 2021 (SOURCE DGRP)',
                'actif'       => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        } else {
            DB::table('circuits')->where('id', $circuitId)->update([
                'nom'         => 'Circuit Ordonnance',
                'description' => 'Circuit d\'adoption, de promulgation et de publication des ordonnances — Décret N°00178/PR/MRICAAI du 12 juillet 2021 (SOURCE DGRP)',
                'actif'       => true,
                'updated_at'  => $now,
            ]);
        }

        // ── Résolution institutions ────────────────────────────────────────────
        $bySigle = DB::table('institutions')->pluck('id', 'sigle');

        $mririId = $bySigle['MRIRI'] ?? null; // Ministère initiateur (placeholder)
        $sggId   = $bySigle['SGG']   ?? null; // Secrétariat Général du Gouvernement
        $prId    = $bySigle['PR']    ?? null; // Présidence de la République
        $grgId   = $bySigle['GRG']   ?? null; // Gouvernement / Conseil des Ministres
        $ccId    = $bySigle['CC']    ?? null; // Cour Constitutionnelle
        $pgId    = $bySigle['PG']    ?? null; // Parlement du Gabon
        $jorgId  = $bySigle['JORG']  ?? null; // Journal Officiel

        if (! $mririId || ! $sggId || ! $prId || ! $grgId || ! $ccId || ! $pgId || ! $jorgId) {
            return;
        }

        // ── Suppression des anciennes étapes + insertion du circuit officiel ───
        DB::table('etapes_circuits')->where('circuit_id', $circuitId)->delete();

        DB::table('etapes_circuits')->insert([
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 1,
                'nom'            => 'Élaboration du projet',
                'description'    => 'Élaboration du projet d\'Ordonnance par le Ministère initiateur et transmission au SGG.',
                'institution_id' => $mririId, // placeholder = institution initiatrice du texte
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 2,
                'nom'            => 'Harmonisation — SGG',
                'description'    => 'Harmonisation et contreseings ministériels par le Secrétariat Général du Gouvernement. Transmission au SG de la Présidence.',
                'institution_id' => $sggId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 3,
                'nom'            => 'Enregistrement — Présidence',
                'description'    => 'Enregistrement du projet d\'Ordonnance au Secrétariat Général de la Présidence de la République.',
                'institution_id' => $prId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 4,
                'nom'            => 'Adoption — Conseil des Ministres',
                'description'    => 'Inscription, examen et adoption du projet d\'Ordonnance en Conseil des Ministres.',
                'institution_id' => $grgId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 5,
                'nom'            => 'Contrôle constitutionnel',
                'description'    => 'Saisine de la Cour Constitutionnelle pour contrôle de constitutionnalité et notification de la décision au SGG.',
                'institution_id' => $ccId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 6,
                'nom'            => 'Signature et Promulgation — Président',
                'description'    => 'Signature du projet d\'Ordonnance par le Président de la République et promulgation. Transmission au Journal Officiel.',
                'institution_id' => $prId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 7,
                'nom'            => 'Publication au Journal Officiel',
                'description'    => 'Publication de l\'Ordonnance au Journal Officiel de la République Gabonaise.',
                'institution_id' => $jorgId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 8,
                'nom'            => 'Ratification parlementaire (Facultatif)',
                'description'    => 'Ratification de l\'Ordonnance par le Parlement au cours de la session parlementaire (uniquement pour les ordonnances relevant du domaine de la loi organique).',
                'institution_id' => $pgId,
                'obligatoire'    => false,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Données métier officielles : pas de rollback destructif.
    }
};
