<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etapes_circuits', function (Blueprint $table) {
            if (! Schema::hasColumn('etapes_circuits', 'nom')) {
                $table->string('nom')->nullable()->after('ordre');
            }

            if (! Schema::hasColumn('etapes_circuits', 'description')) {
                $table->text('description')->nullable()->after('nom');
            }
        });
    }

    public function down(): void
    {
        Schema::table('etapes_circuits', function (Blueprint $table) {
            if (Schema::hasColumn('etapes_circuits', 'description')) {
                $table->dropColumn('description');
            }

            if (Schema::hasColumn('etapes_circuits', 'nom')) {
                $table->dropColumn('nom');
            }
        });
    }
};
