<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pour tous les textes déjà créés qui n'ont aucune entrée d'historique
 * pour leur première étape de circuit, insère automatiquement une entrée
 * 'valide' sur cette étape afin que le circuit passe à l'étape 2.
 *
 * Cela corrige les textes initiés avant l'ajout de l'auto-validation dans store().
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        // Utilise le premier super admin comme auteur des entrées rétroactives (user_id NOT NULL)
        $superAdminId = DB::table('users')->where('is_supra_admin', true)->value('id') ?? 1;

        foreach (['lois' => 'loi', 'ordonnances' => 'ordonnance', 'decrets' => 'decret'] as $table => $type) {
            $texts = DB::table($table)
                ->whereNotNull('circuit_id')
                ->get(['id', 'circuit_id', 'created_at']);

            foreach ($texts as $text) {
                // Étape 1 du circuit (ordre = 1)
                $firstStep = DB::table('etapes_circuits')
                    ->where('circuit_id', $text->circuit_id)
                    ->orderBy('ordre')
                    ->first(['id']);

                if (! $firstStep) {
                    continue;
                }

                // Vérifie si une entrée 'valide' existe déjà pour cette étape et ce texte
                $exists = DB::table('historiques_etapes_textes')
                    ->where('texte_type', $type)
                    ->where('texte_id', $text->id)
                    ->where('etape_circuit_id', $firstStep->id)
                    ->where('statut', 'valide')
                    ->exists();

                if (! $exists) {
                    DB::table('historiques_etapes_textes')->insert([
                        'texte_type'       => $type,
                        'texte_id'         => $text->id,
                        'etape_circuit_id' => $firstStep->id,
                        'statut'           => 'valide',
                        'commentaire'      => 'Texte initié. (correction rétroactive)',
                        'user_id'          => $superAdminId,
                        'created_at'       => $text->created_at ?? $now,
                        'updated_at'       => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Supprime uniquement les entrées créées par cette migration (commentaire identifiable)
        DB::table('historiques_etapes_textes')
            ->where('commentaire', 'Texte initié. (correction rétroactive)')
            ->delete();
    }
};
