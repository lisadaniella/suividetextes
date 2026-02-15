<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historiques_etapes_textes', function (Blueprint $table) {
            $table->id();
            $table->string('texte_type'); // loi / decret / ordonnance
            $table->unsignedBigInteger('texte_id');
            $table->foreignId('etape_circuit_id')->constrained('etapes_circuits')->onDelete('cascade');
            $table->enum('statut', ['en_cours', 'valide', 'rejete'])->default('en_cours');
            $table->text('commentaire')->nullable();
            $table->foreignId('user_id')->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historiques_etapes_textes');
    }
};
