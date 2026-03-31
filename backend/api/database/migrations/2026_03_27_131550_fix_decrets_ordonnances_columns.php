<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── decrets ────────────────────────────────────────────────────────
        Schema::table('decrets', function (Blueprint $table) {
            // institution_initiateur_id → institution_id
            if (Schema::hasColumn('decrets', 'institution_initiateur_id') && !Schema::hasColumn('decrets', 'institution_id')) {
                $table->renameColumn('institution_initiateur_id', 'institution_id');
            }
            // Ajouter colonne etat si absente
            if (!Schema::hasColumn('decrets', 'etat')) {
                $table->string('etat', 50)->nullable()->after('circuit_id');
            }
        });

        // ── ordonnances ────────────────────────────────────────────────────
        Schema::table('ordonnances', function (Blueprint $table) {
            // institution_initiateur_id → institution_id
            if (Schema::hasColumn('ordonnances', 'institution_initiateur_id') && !Schema::hasColumn('ordonnances', 'institution_id')) {
                $table->renameColumn('institution_initiateur_id', 'institution_id');
            }
            // Ajouter colonne etat si absente
            if (!Schema::hasColumn('ordonnances', 'etat')) {
                $table->string('etat', 50)->nullable()->after('circuit_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('decrets', function (Blueprint $table) {
            if (Schema::hasColumn('decrets', 'institution_id') && !Schema::hasColumn('decrets', 'institution_initiateur_id')) {
                $table->renameColumn('institution_id', 'institution_initiateur_id');
            }
            if (Schema::hasColumn('decrets', 'etat')) {
                $table->dropColumn('etat');
            }
        });

        Schema::table('ordonnances', function (Blueprint $table) {
            if (Schema::hasColumn('ordonnances', 'institution_id') && !Schema::hasColumn('ordonnances', 'institution_initiateur_id')) {
                $table->renameColumn('institution_id', 'institution_initiateur_id');
            }
            if (Schema::hasColumn('ordonnances', 'etat')) {
                $table->dropColumn('etat');
            }
        });
    }
};
