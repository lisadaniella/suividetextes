<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $circuitId = DB::table('circuits')->where('type_texte', 'loi')->value('id');

        if (! $circuitId) {
            $circuitId = DB::table('circuits')->insertGetId([
                'nom' => 'Circuit Loi',
                'type_texte' => 'loi',
                'description' => 'Circuit de jeu d\'essai pour les propositions de loi',
                'actif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('circuits')->where('id', $circuitId)->update([
                'nom' => 'Circuit Loi',
                'description' => 'Circuit de jeu d\'essai pour les propositions de loi',
                'actif' => true,
                'updated_at' => $now,
            ]);
        }

        $institutionsBySigle = DB::table('institutions')->pluck('id', 'sigle');

        $steps = [
            ['ordre' => 1, 'nom' => 'Initiation du projet de loi', 'description' => 'Saisie et dépôt du texte par le ministère initiateur', 'sigle' => 'MRIRI', 'peut_retourner' => true],
            ['ordre' => 2, 'nom' => 'Arbitrage gouvernemental', 'description' => 'Contrôle de cohérence et arbitrage interministériel', 'sigle' => 'SGG', 'peut_retourner' => true],
            ['ordre' => 3, 'nom' => 'Examen parlementaire', 'description' => 'Transmission et examen du texte par l’Assemblée Nationale', 'sigle' => 'AN', 'peut_retourner' => true],
            ['ordre' => 4, 'nom' => 'Contrôle constitutionnel', 'description' => 'Contrôle de conformité avant promulgation', 'sigle' => 'CC', 'peut_retourner' => true],
            ['ordre' => 5, 'nom' => 'Promulgation', 'description' => 'Promulgation de la loi par la Présidence de la République', 'sigle' => 'PR', 'peut_retourner' => false],
            ['ordre' => 6, 'nom' => 'Publication au Journal Officiel', 'description' => 'Publication définitive au Journal Officiel', 'sigle' => 'JORG', 'peut_retourner' => false],
        ];

        foreach ($steps as $step) {
            if (! isset($institutionsBySigle[$step['sigle']])) {
                return;
            }
        }

        DB::table('etapes_circuits')->where('circuit_id', $circuitId)->delete();

        DB::table('etapes_circuits')->insert(array_map(
            fn (array $step) => [
                'circuit_id' => $circuitId,
                'ordre' => $step['ordre'],
                'nom' => $step['nom'],
                'description' => $step['description'],
                'institution_id' => $institutionsBySigle[$step['sigle']],
                'obligatoire' => true,
                'peut_retourner' => $step['peut_retourner'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $steps,
        ));
    }

    public function down(): void
    {
        // Donnees metier de test conservees: pas de rollback destructif.
    }
};
