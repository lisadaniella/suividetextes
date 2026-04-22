<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circuits', function (Blueprint $table) {
            $table->unique('type_texte', 'circuits_type_texte_unique');
        });

        Schema::table('etapes_circuits', function (Blueprint $table) {
            $table->unique(['circuit_id', 'ordre'], 'etapes_circuits_circuit_id_ordre_unique');
        });
    }

    public function down(): void
    {
        Schema::table('etapes_circuits', function (Blueprint $table) {
            $table->dropUnique('etapes_circuits_circuit_id_ordre_unique');
        });

        Schema::table('circuits', function (Blueprint $table) {
            $table->dropUnique('circuits_type_texte_unique');
        });
    }
};
