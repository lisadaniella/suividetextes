<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Circuit officiel — Proposition de loi (v2)
 * Ajoute une étape "Harmonisation finale — SGG" entre le Conseil Interministériel
 * et l'Adoption en Conseil des Ministres (retour au SGG pour harmonisation finale
 * avant passage en Conseil des Ministres).
 *
 * Un nouveau circuit est créé (et marqué actif) plutôt que de modifier le circuit
 * existant en place, pour ne pas fausser la progression des textes déjà en cours
 * dessus (leur "étape active" est déduite du nombre d'étapes validées + de l'ordre
 * des étapes : insérer une étape au milieu d'un circuit déjà entamé décale tout).
 * L'ancien circuit est désactivé (actif=false) mais conservé intact pour les
 * textes qui y sont déjà engagés.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $oldCircuit = DB::table('circuits')->where('type_texte', 'loi')->where('actif', true)->first();
        if (! $oldCircuit) {
            return;
        }

        $oldSteps = DB::table('etapes_circuits')->where('circuit_id', $oldCircuit->id)->orderBy('ordre')->get();
        if ($oldSteps->count() < 8) {
            // Circuit inattendu (pas le circuit officiel à 8 étapes) — on n'y touche pas.
            return;
        }

        $bySigle = DB::table('institutions')->pluck('id', 'sigle');
        $sggId = $bySigle['SGG'] ?? null;
        if (! $sggId) {
            return;
        }

        // ── 1. Désactiver l'ancien circuit ──────────────────────────────────
        DB::table('circuits')->where('id', $oldCircuit->id)->update(['actif' => false, 'updated_at' => $now]);

        // ── 2. Créer le nouveau circuit actif ───────────────────────────────
        $newCircuitId = DB::table('circuits')->insertGetId([
            'nom'         => $oldCircuit->nom,
            'type_texte'  => 'loi',
            'description' => $oldCircuit->description,
            'actif'       => true,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        // ── 3. Recopier les étapes 1 à 5 telles quelles ─────────────────────
        $ordre = 1;
        foreach ($oldSteps->take(5) as $step) {
            DB::table('etapes_circuits')->insert([
                'circuit_id'         => $newCircuitId,
                'ordre'              => $ordre,
                'nom'                => $step->nom,
                'description'        => $step->description,
                'institution_id'     => $step->institution_id,
                'institution_source' => $ordre === 3 ? 'ministere_concerne' : null,
                'obligatoire'        => $step->obligatoire,
                'peut_retourner'     => $step->peut_retourner,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            $ordre++;
        }

        // ── 4. Nouvelle étape 6 : Harmonisation finale — SGG ────────────────
        DB::table('etapes_circuits')->insert([
            'circuit_id'         => $newCircuitId,
            'ordre'              => $ordre,
            'nom'                => 'Harmonisation finale — SGG',
            'description'        => 'Retour au Secrétariat Général du Gouvernement pour harmonisation finale des conclusions du Conseil Interministériel, avant passage en Conseil des Ministres.',
            'institution_id'     => $sggId,
            'institution_source' => null,
            'obligatoire'        => true,
            'peut_retourner'     => true,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
        $ordre++;

        // ── 5. Recopier les étapes restantes (Adoption, Avis CE, Publication) ─
        foreach ($oldSteps->skip(5) as $step) {
            DB::table('etapes_circuits')->insert([
                'circuit_id'         => $newCircuitId,
                'ordre'              => $ordre,
                'nom'                => $step->nom,
                'description'        => $step->description,
                'institution_id'     => $step->institution_id,
                'institution_source' => null,
                'obligatoire'        => $step->obligatoire,
                'peut_retourner'     => $step->peut_retourner,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            $ordre++;
        }
    }

    public function down(): void
    {
        // Données métier officielles : pas de rollback destructif.
        // Pour annuler manuellement : réactiver l'ancien circuit et désactiver/retirer le nouveau.
    }
};
