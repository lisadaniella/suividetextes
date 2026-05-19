<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ajout de l'étape "Initiation du texte" en tête du circuit Ordonnance.
 * Tous les textes démarrent par une initiation formelle par le Ministère initiateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $circuitId = DB::table('circuits')->where('type_texte', 'ordonnance')->value('id');
        if (! $circuitId) {
            return;
        }

        $bySigle = DB::table('institutions')->pluck('id', 'sigle');
        $mririId = $bySigle['MRIRI'] ?? null;
        $sggId   = $bySigle['SGG']   ?? null;
        $prId    = $bySigle['PR']    ?? null;
        $grgId   = $bySigle['GRG']   ?? null;
        $ccId    = $bySigle['CC']    ?? null;
        $jorgId  = $bySigle['JORG']  ?? null;
        $pgId    = $bySigle['PG']    ?? null;

        if (! $mririId || ! $sggId || ! $prId || ! $grgId || ! $ccId || ! $jorgId || ! $pgId) {
            return;
        }

        // Suppression des anciennes étapes et réinsertion avec Initiation en tête
        DB::table('etapes_circuits')->where('circuit_id', $circuitId)->delete();

        DB::table('etapes_circuits')->insert([
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 1,
                'nom'            => 'Initiation du texte',
                'description'    => 'Initiation formelle du projet d\'Ordonnance par le Ministère initiateur. Saisie et soumission du texte dans le système.',
                'institution_id' => $mririId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 2,
                'nom'            => 'Élaboration du projet',
                'description'    => 'Élaboration du projet d\'Ordonnance par le Ministère initiateur et transmission au SGG.',
                'institution_id' => $mririId,
                'obligatoire'    => true,
                'peut_retourner' => false,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'circuit_id'     => $circuitId,
                'ordre'          => 3,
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
                'ordre'          => 4,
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
                'ordre'          => 5,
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
                'ordre'          => 6,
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
                'ordre'          => 7,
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
                'ordre'          => 8,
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
                'ordre'          => 9,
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
