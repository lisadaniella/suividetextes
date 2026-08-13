<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retire la contrainte unique sur circuits.type_texte.
 *
 * Elle empêchait toute forme de "versioning" de circuit (garder un ancien
 * circuit désactivé intact pour les textes déjà engagés, tout en activant
 * un nouveau circuit pour les textes futurs). Tout le code applicatif qui
 * sélectionne un circuit filtre déjà systématiquement sur `actif = true`
 * en plus de `type_texte` (LoiController, DecretController,
 * OrdonnanceController @store) — rien ne dépend de l'unicité stricte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circuits', function (Blueprint $table) {
            $table->dropUnique('circuits_type_texte_unique');
        });
    }

    public function down(): void
    {
        Schema::table('circuits', function (Blueprint $table) {
            $table->unique('type_texte', 'circuits_type_texte_unique');
        });
    }
};
