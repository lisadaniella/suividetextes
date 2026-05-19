<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decrets', function (Blueprint $table) {
            if (! Schema::hasColumn('decrets', 'date_publication')) {
                $table->date('date_publication')->nullable()->after('date_signature');
            }
        });

        Schema::table('ordonnances', function (Blueprint $table) {
            if (! Schema::hasColumn('ordonnances', 'date_publication')) {
                $table->date('date_publication')->nullable()->after('date_signature');
            }
        });
    }

    public function down(): void
    {
        Schema::table('decrets', function (Blueprint $table) {
            if (Schema::hasColumn('decrets', 'date_publication')) {
                $table->dropColumn('date_publication');
            }
        });

        Schema::table('ordonnances', function (Blueprint $table) {
            if (Schema::hasColumn('ordonnances', 'date_publication')) {
                $table->dropColumn('date_publication');
            }
        });
    }
};
