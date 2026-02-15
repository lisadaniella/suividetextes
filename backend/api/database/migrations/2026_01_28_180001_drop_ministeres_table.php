<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Supprimer la table ministeres si elle existe
        if (Schema::hasTable('ministeres')) {
            Schema::dropIfExists('ministeres');
        }
    }

    public function down(): void
    {
        // Pas de restoration nécessaire
    }
};
