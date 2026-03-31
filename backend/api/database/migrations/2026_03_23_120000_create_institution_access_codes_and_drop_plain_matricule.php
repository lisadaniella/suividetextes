<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('institution_access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->string('code_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();

            $table->unique('institution_id');
        });

        // Migrer les anciens matricules en version hashée.
        if (Schema::hasColumn('institutions', 'matricule')) {
            $institutions = DB::table('institutions')
                ->select('id', 'matricule')
                ->whereNotNull('matricule')
                ->get();

            foreach ($institutions as $institution) {
                DB::table('institution_access_codes')->insert([
                    'institution_id' => $institution->id,
                    'code_hash' => Hash::make($institution->matricule),
                    'is_active' => true,
                    'last_rotated_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Schema::table('institutions', function (Blueprint $table) {
                $table->dropColumn('matricule');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (!Schema::hasColumn('institutions', 'matricule')) {
                $table->string('matricule')->nullable()->after('sigle');
            }
        });

        Schema::dropIfExists('institution_access_codes');
    }
};
