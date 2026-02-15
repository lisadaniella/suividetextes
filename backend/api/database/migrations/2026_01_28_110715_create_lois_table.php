<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lois', function (Blueprint $table) {
            $table->id();
            $table->string('numero_loi', 100)->unique();
            $table->string('titre', 255);
            $table->text('contenu');
            $table->date('date_publication')->nullable();
            $table->foreignId('institution_id')->constrained('institutions')->onDelete('cascade');
            $table->foreignId('circuit_id')->constrained('circuits')->onDelete('cascade');
            $table->string('etat')->default('brouillon');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lois');
    }
};
