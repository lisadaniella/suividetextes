<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS vue_circuits_etapes');

        DB::statement(<<<'SQL'
            CREATE VIEW vue_circuits_etapes AS
            SELECT
                c.id,
                c.nom,
                c.type_texte,
                c.description,
                c.actif,
                COALESCE(
                    jsonb_agg(
                        jsonb_build_object(
                            'id', e.id,
                            'ordre', e.ordre,
                            'nom', e.nom,
                            'description', e.description,
                            'institution_id', e.institution_id,
                            'institution_sigle', i.sigle,
                            'institution_nom', i.nom,
                            'obligatoire', e.obligatoire,
                            'peut_retourner', e.peut_retourner
                        )
                        ORDER BY e.ordre
                    ) FILTER (WHERE e.id IS NOT NULL),
                    '[]'::jsonb
                ) AS etapes
            FROM circuits c
            LEFT JOIN etapes_circuits e ON e.circuit_id = c.id
            LEFT JOIN institutions i ON i.id = e.institution_id
            GROUP BY c.id, c.nom, c.type_texte, c.description, c.actif
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vue_circuits_etapes');
    }
};
