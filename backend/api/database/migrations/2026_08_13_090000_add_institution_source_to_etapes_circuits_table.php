<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permet à une étape de circuit de résoudre son institution responsable
 * dynamiquement (par texte) plutôt que via un institution_id fixe.
 * Valeur 'ministere_concerne' : résout depuis lois.ministere_concerne_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etapes_circuits', function (Blueprint $table) {
            if (! Schema::hasColumn('etapes_circuits', 'institution_source')) {
                $table->string('institution_source', 50)->nullable()->after('institution_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('etapes_circuits', function (Blueprint $table) {
            if (Schema::hasColumn('etapes_circuits', 'institution_source')) {
                $table->dropColumn('institution_source');
            }
        });
    }
};
