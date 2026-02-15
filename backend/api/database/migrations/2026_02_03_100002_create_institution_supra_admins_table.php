<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('institution_supra_admins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('institution_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('promoted_by')->nullable(); // Qui a promu (user_id ou null si seed)
            $table->timestamp('promoted_at')->useCurrent();
            $table->timestamps();

            // Foreign keys
            $table->foreign('institution_id')->references('id')->on('institutions')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('promoted_by')->references('id')->on('users')->onDelete('set null');

            // Unique constraint: une seule supra-admin par institution
            $table->unique('institution_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('institution_supra_admins');
    }
};
