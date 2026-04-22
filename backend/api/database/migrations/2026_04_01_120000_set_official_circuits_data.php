<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $circuits = [
            [
                'nom' => 'Circuit Loi',
                'type_texte' => 'loi',
                'description' => 'Circuit de validation interministériel pour les lois',
                'actif' => true,
            ],
            [
                'nom' => 'Circuit Arrêté',
                'type_texte' => 'decret',
                'description' => 'Circuit de validation interministériel pour les arrêtés',
                'actif' => true,
            ],
            [
                'nom' => 'Circuit Ordonnance',
                'type_texte' => 'ordonnance',
                'description' => 'Circuit de validation interministériel pour les ordonnances',
                'actif' => true,
            ],
        ];

        foreach ($circuits as $circuit) {
            $existing = DB::table('circuits')->where('type_texte', $circuit['type_texte'])->first();

            if ($existing) {
                DB::table('circuits')
                    ->where('id', $existing->id)
                    ->update([
                        'nom' => $circuit['nom'],
                        'description' => $circuit['description'],
                        'actif' => $circuit['actif'],
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('circuits')->insert([
                    'nom' => $circuit['nom'],
                    'type_texte' => $circuit['type_texte'],
                    'description' => $circuit['description'],
                    'actif' => $circuit['actif'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $circuitsByType = DB::table('circuits')->pluck('id', 'type_texte');

        if (isset($circuitsByType['loi'])) {
            DB::table('etapes_circuits')->where('circuit_id', $circuitsByType['loi'])->delete();
        }

        if (isset($circuitsByType['ordonnance'])) {
            DB::table('etapes_circuits')->where('circuit_id', $circuitsByType['ordonnance'])->delete();
        }

        if (! isset($circuitsByType['decret'])) {
            return;
        }

        $institutionsBySigle = DB::table('institutions')->pluck('id', 'sigle');

        $mririId = $institutionsBySigle['MRIRI'] ?? null;
        $vpgId = $institutionsBySigle['VPG'] ?? null;
        $sggId = $institutionsBySigle['SGG'] ?? null;
        $jorgId = $institutionsBySigle['JORG'] ?? null;

        if (! $mririId || ! $vpgId || ! $sggId || ! $jorgId) {
            return;
        }

        $decretCircuitId = $circuitsByType['decret'];

        DB::table('etapes_circuits')->where('circuit_id', $decretCircuitId)->delete();

        DB::table('etapes_circuits')->insert([
            [
                'circuit_id' => $decretCircuitId,
                'ordre' => 1,
                'nom' => 'Préparation des arrêtés',
                'description' => 'Rédaction et préparation initiale par le ministère initiateur',
                'institution_id' => $mririId,
                'obligatoire' => true,
                'peut_retourner' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'circuit_id' => $decretCircuitId,
                'ordre' => 2,
                'nom' => 'Signature des ministres concernés',
                'description' => 'Collecte des signatures des ministres responsables',
                'institution_id' => $vpgId,
                'obligatoire' => true,
                'peut_retourner' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'circuit_id' => $decretCircuitId,
                'ordre' => 3,
                'nom' => 'Enregistrement et transmission au Journal Officiel',
                'description' => 'Enregistrement officiel et transmission au Journal Officiel par le SGG',
                'institution_id' => $sggId,
                'obligatoire' => true,
                'peut_retourner' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'circuit_id' => $decretCircuitId,
                'ordre' => 4,
                'nom' => 'Enregistrement et publication',
                'description' => 'Publication définitive de l\'arrêté au Journal Officiel',
                'institution_id' => $jorgId,
                'obligatoire' => true,
                'peut_retourner' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Donnees metier conservees: pas de rollback destructif.
    }
};
