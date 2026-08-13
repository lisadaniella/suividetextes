<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ministère concerné par le sujet d'une proposition de loi, choisi par
 * l'initiateur à la création. Pilote l'institution responsable de l'étape
 * "Examen — Ministère concerné" (cf. institution_source sur etapes_circuits).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lois', function (Blueprint $table) {
            if (! Schema::hasColumn('lois', 'ministere_concerne_id')) {
                $table->foreignId('ministere_concerne_id')
                    ->nullable()
                    ->after('institution_id')
                    ->constrained('institutions')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('lois', function (Blueprint $table) {
            if (Schema::hasColumn('lois', 'ministere_concerne_id')) {
                $table->dropConstrainedForeignId('ministere_concerne_id');
            }
        });
    }
};
