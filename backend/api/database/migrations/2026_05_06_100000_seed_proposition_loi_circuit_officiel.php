<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Circuit officiel — Proposition de loi
 * Source : Décret N°0238/PR du mai 2025 réglementant les procédures d'Adoption,
 * de Promulgation et de Publication des textes Législatifs et Réglementaires
 * en République Gabonaise (SOURCE DGRP).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Colonnes manquantes dans la table lois ──────────────────────────
        Schema::table('lois', function (Blueprint $table) {
            if (! Schema::hasColumn('lois', 'type_loi')) {
                $table->enum('type_loi', ['proposition', 'projet'])
                    ->default('proposition')
                    ->after('etat')
                    ->comment('proposition = initiée par le Parlement ; projet = initiée par le Gouvernement');
            }
            if (! Schema::hasColumn('lois', 'date_depot_parlement')) {
                $table->date('date_depot_parlement')
                    ->nullable()
                    ->after('date_publication')
                    ->comment('Date de dépôt de la proposition au Parlement');
            }
            if (! Schema::hasColumn('lois', 'chambre_initiatrice')) {
                $table->string('chambre_initiatrice', 60)
                    ->nullable()
                    ->after('date_depot_parlement')
                    ->comment('Chambre initiatrice : Assemblée Nationale, Sénat ou Deux Chambres');
            }
        });

        $now = now();

        // ── 2. Institution : Conseil Interministériel ──────────────────────────
        $cintId = DB::table('institutions')->where('sigle', 'CINT')->value('id');
        if (! $cintId) {
            $cintId = DB::table('institutions')->insertGetId([
                'nom'        => 'Conseil Interministériel',
                'sigle'      => 'CINT',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ── 3. Circuit Loi — mise à jour nom + description ─────────────────────
        $circuitId = DB::table('circuits')->where('type_texte', 'loi')->value('id');
        if (! $circuitId) {
            return;
        }

        DB::table('circuits')->where('id', $circuitId)->update([
            'nom'         => 'Circuit Proposition de loi',
            'description' => 'Circuit d\'élaboration, d\'adoption, de promulgation et de publication des propositions de loi — Décret N°0238/PR du mai 2025 (SOURCE DGRP)',
            'updated_at'  => $now,
        ]);

        // ── 4. Résolution des institution_id ───────────────────────────────────
        $bySigle = DB::table('institutions')->pluck('id', 'sigle');

        $pgId    = $bySigle['PG']    ?? null;   // Parlement du Gabon
        $mririId = $bySigle['MRRI'] ?? $bySigle['MRIRI'] ?? null;   // Ministère de la Réforme et des Relations avec les Institutions
        $sggId   = $bySigle['SGG']   ?? null;   // SGG
        $cintId  = $bySigle['CINT']  ?? $cintId; // Conseil Interministériel
        $grgId   = $bySigle['GRG']   ?? null;   // Gouvernement (Conseil des Ministres)
        $ceId    = $bySigle['CE']    ?? null;   // Conseil d'État
        $jorgId  = $bySigle['JORG']  ?? null;   // Journal Officiel

        if (! $pgId || ! $mririId || ! $sggId || ! $cintId || ! $grgId || ! $ceId || ! $jorgId) {
            // Institutions requises absentes — on abandonne sans détruire.
            return;
        }

        // ── 5. Suppression des anciennes étapes + insertion du circuit officiel ─
        DB::table('etapes_circuits')->where('circuit_id', $circuitId)->delete();

        DB::table('etapes_circuits')->insert([
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 1,
                'nom'            => 'Initiation parlementaire',
                'description'    => 'Élaboration, examen et adoption de la Proposition de loi par les deux Chambres du Parlement (Assemblée Nationale et Sénat). Transmission au Ministère de la Réforme et des Relations avec les Institutions (MRRI).',
                'institution_id' => $pgId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 2,
                'nom'            => 'Réception — MRRI',
                'description'    => 'Réception de la Proposition de loi par le Ministère de la Réforme et des Relations avec les Institutions (MRRI). Transmission au Ministère concerné par la question.',
                'institution_id' => $mririId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 3,
                'nom'            => 'Examen — Ministère concerné',
                'description'    => 'Réception, examen et émission d\'avis sur la Proposition de loi par le Ministère concerné par la question. Transmission au SGG.',
                'institution_id' => $mririId, // placeholder : le ministère concerné est l'institution initiatrice du texte
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 4,
                'nom'            => 'Examen et harmonisation — SGG',
                'description'    => 'Examen, harmonisation et préparation pour le Conseil Interministériel par le Secrétariat Général du Gouvernement.',
                'institution_id' => $sggId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 5,
                'nom'            => 'Conseil Interministériel',
                'description'    => 'Présentation, examen et inscription de la Proposition de loi au Conseil des Ministres. Retour possible au SGG.',
                'institution_id' => $cintId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 6,
                'nom'            => 'Adoption — Conseil des Ministres',
                'description'    => 'Examen et adoption définitive de la Proposition de loi en Conseil des Ministres.',
                'institution_id' => $grgId,
                'obligatoire'    => true,
                'peut_retourner' => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 7,
                'nom'            => 'Avis Conseil d\'État (Facultatif)',
                'description'    => 'Recueil, examen et émission de l\'avis du Conseil d\'État. Étape facultative — peut être sautée.',
                'institution_id' => $ceId,
                'obligatoire'    => false,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 8,
                'nom'            => 'Publication au Journal Officiel',
                'description'    => 'Publication définitive de la loi au Journal Officiel de la République Gabonaise.',
                'institution_id' => $jorgId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Données métier officielles : pas de rollback destructif.
        // Pour annuler manuellement : supprimer les étapes du circuit loi
        // et retirer les colonnes ajoutées à lois.
    }
};
