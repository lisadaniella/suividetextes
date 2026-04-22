<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('roles')->insertOrIgnore([
            [
                'nom' => 'Ministre',
                'description' => 'Signe les textes a l etape de signature des ministres concernes.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $decretCircuitId = DB::table('circuits')
            ->where('type_texte', 'decret')
            ->value('id');

        if (! $decretCircuitId) {
            return;
        }

        $institutionsBySigle = DB::table('institutions')->pluck('id', 'sigle');
        $mririId = $institutionsBySigle['MRIRI'] ?? null;
        $sggId = $institutionsBySigle['SGG'] ?? null;
        $jorgId = $institutionsBySigle['JORG'] ?? null;

        if (! $mririId || ! $sggId || ! $jorgId) {
            return;
        }

        $steps = [
            [
                'ordre' => 1,
                'nom' => 'Preparation des arretes',
                'description' => 'Preparation des arretes par les services competents du ministere initiateur.',
                'institution_id' => $mririId,
                'obligatoire' => true,
                'peut_retourner' => true,
            ],
            [
                'ordre' => 2,
                'nom' => 'Signature des ministres concernes',
                'description' => 'Signature ministerielle du texte par le role Ministre du ministere initiateur.',
                'institution_id' => $mririId,
                'obligatoire' => true,
                'peut_retourner' => true,
            ],
            [
                'ordre' => 3,
                'nom' => 'Enregistrement et transmission au Journal Officiel',
                'description' => 'Enregistrement et transmission au Journal Officiel par le Secretariat General du Gouvernement.',
                'institution_id' => $sggId,
                'obligatoire' => true,
                'peut_retourner' => false,
            ],
            [
                'ordre' => 4,
                'nom' => 'Enregistrement et publication',
                'description' => 'Enregistrement et publication au Journal Officiel.',
                'institution_id' => $jorgId,
                'obligatoire' => true,
                'peut_retourner' => false,
            ],
        ];

        foreach ($steps as $step) {
            $existingId = DB::table('etapes_circuits')
                ->where('circuit_id', $decretCircuitId)
                ->where('ordre', $step['ordre'])
                ->value('id');

            $payload = [
                'circuit_id' => $decretCircuitId,
                'ordre' => $step['ordre'],
                'nom' => $step['nom'],
                'description' => $step['description'],
                'institution_id' => $step['institution_id'],
                'obligatoire' => $step['obligatoire'],
                'peut_retourner' => $step['peut_retourner'],
                'updated_at' => $now,
            ];

            if ($existingId) {
                DB::table('etapes_circuits')->where('id', $existingId)->update($payload);
            } else {
                DB::table('etapes_circuits')->insert(array_merge($payload, [
                    'created_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        // Pas de rollback destructif sur ce referentiel metier.
    }
};
