<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')                  // utilisateur destinataire
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->string('titre', 255);                // titre de la notification
            $table->text('contenu');                     // contenu détaillé
            $table->boolean('lu')->default(false);       // statut lu/non lu
            $table->foreignId('institution_id')          // institution liée
                  ->nullable()
                  ->constrained('institutions')
                  ->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
