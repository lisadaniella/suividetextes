<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distingue "Décret" et "Arrêté" au sein de la même table (même circuit,
 * même workflow) : ils partagent la même procédure administrative, mais
 * doivent être classés séparément dans l'interface (archives, documents,
 * tableau de bord). Défaut 'arrete' pour rester cohérent avec le libellé
 * unique utilisé jusqu'ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decrets', function (Blueprint $table) {
            if (! Schema::hasColumn('decrets', 'type_decret')) {
                $table->enum('type_decret', ['decret', 'arrete'])
                    ->default('arrete')
                    ->after('etat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('decrets', function (Blueprint $table) {
            if (Schema::hasColumn('decrets', 'type_decret')) {
                $table->dropColumn('type_decret');
            }
        });
    }
};
