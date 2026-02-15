<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordonnances', function (Blueprint $table) {
            $table->id();
            $table->string('numero_ordonnance', 100)->unique();
            $table->string('objet', 255);
            $table->text('contenu');
            $table->date('date_signature')->nullable();
            $table->foreignId('institution_initiateur_id')->constrained('institutions')->onDelete('cascade');
            $table->foreignId('circuit_id')->constrained('circuits')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordonnances');
    }
};
