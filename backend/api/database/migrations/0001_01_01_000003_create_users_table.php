<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            
            // Informations de base
            $table->string('nom', 100);
            $table->string('prenom', 100)->nullable();
            $table->string('email', 255)->unique();          // E-mail pour login
            $table->timestamp('email_verified_at')->nullable(); 
            $table->string('password', 255);                 // Mot de passe hashé (bcrypt/argon2)
            
            // Lien avec l'institution
            $table->foreignId('institution_id')
                  ->nullable()
                  ->constrained('institutions')
                  ->onDelete('set null');

            // Rôle défini par le super-admin (référence à la table roles)
            $table->foreignId('role_id')
                ->nullable()
                ->constrained('roles')
                ->onDelete('set null');

            // Champ pour "se souvenir de moi"
            $table->rememberToken();

            // Timestamps
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
