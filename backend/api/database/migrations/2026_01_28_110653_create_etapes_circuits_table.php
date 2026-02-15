<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapes_circuits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circuit_id')->constrained('circuits')->onDelete('cascade');
            $table->integer('ordre');
            $table->foreignId('institution_id')->constrained('institutions')->onDelete('cascade');
            $table->boolean('obligatoire')->default(true);
            $table->boolean('peut_retourner')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapes_circuits');
    }
};
