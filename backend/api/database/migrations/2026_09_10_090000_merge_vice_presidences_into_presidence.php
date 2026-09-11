<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fusionne "Vice-présidence de la République" (VPR) et "Vice-présidence du
 * Gouvernement" (VPG) dans "Présidence de la République" (PR). Le
 * Secrétariat Général du Gouvernement (SGG) reste une entité distincte.
 *
 * Toutes les références (users, notifications, lois, décrets, ordonnances,
 * étapes de circuit, supra-admins, rôles par institution) sont réattribuées
 * à PR avant la suppression de VPR/VPG, car plusieurs de ces tables ont un
 * onDelete('cascade') sur institution_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $institutionsBySigle = DB::table('institutions')->pluck('id', 'sigle');

        $prId = $institutionsBySigle['PR'] ?? null;
        $sourceIds = array_values(array_filter([
            $institutionsBySigle['VPR'] ?? null,
            $institutionsBySigle['VPG'] ?? null,
        ]));

        if (! $prId || empty($sourceIds)) {
            return;
        }

        foreach ($sourceIds as $sourceId) {
            DB::table('users')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            DB::table('notifications')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            DB::table('lois')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            if (DB::getSchemaBuilder()->hasColumn('lois', 'ministere_concerne_id')) {
                DB::table('lois')
                    ->where('ministere_concerne_id', $sourceId)
                    ->update(['ministere_concerne_id' => $prId, 'updated_at' => $now]);
            }

            DB::table('decrets')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            DB::table('ordonnances')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            DB::table('etapes_circuits')
                ->where('institution_id', $sourceId)
                ->update(['institution_id' => $prId, 'updated_at' => $now]);

            // institution_supra_admins : unique(institution_id) -> une seule
            // ligne peut subsister par institution après fusion.
            if (DB::table('institution_supra_admins')->where('institution_id', $prId)->exists()) {
                DB::table('institution_supra_admins')->where('institution_id', $sourceId)->delete();
            } else {
                DB::table('institution_supra_admins')
                    ->where('institution_id', $sourceId)
                    ->update(['institution_id' => $prId, 'updated_at' => $now]);
            }

            // role_user_institution : unique(user_id, institution_id) -> on
            // supprime les doublons créés par la fusion plutôt que d'échouer.
            $rows = DB::table('role_user_institution')->where('institution_id', $sourceId)->get();
            foreach ($rows as $row) {
                $conflict = DB::table('role_user_institution')
                    ->where('institution_id', $prId)
                    ->where('user_id', $row->user_id)
                    ->exists();

                if ($conflict) {
                    DB::table('role_user_institution')->where('id', $row->id)->delete();
                } else {
                    DB::table('role_user_institution')
                        ->where('id', $row->id)
                        ->update(['institution_id' => $prId, 'updated_at' => $now]);
                }
            }
        }

        DB::table('institutions')->whereIn('id', $sourceIds)->delete();
    }

    public function down(): void
    {
        // Fusion non réversible : les lignes VPR/VPG et les associations
        // d'origine ne peuvent pas être reconstituées de façon fiable.
    }
};
