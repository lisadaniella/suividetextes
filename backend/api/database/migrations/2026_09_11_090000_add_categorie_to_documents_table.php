<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Distingue les documents obligatoires à l'initiation (document principal,
     * exposé des motifs, fiche circulaire) des autres pièces jointes ajoutées
     * plus tard dans le circuit (motif de rejet, correction, etc.).
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('categorie', 50)->nullable()->after('text_step_id');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('categorie');
        });
    }
};
