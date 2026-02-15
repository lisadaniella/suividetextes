<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();

            // Texte juridique concerné
            $table->string('text_type'); 
            // loi | decret | ordonnance
            $table->unsignedBigInteger('text_id');

            // Institution intervenante
            $table->foreignId('institutions_id')
                  ->constrained('institutions')
                  ->cascadeOnDelete();

            // Étape du circuit où l’intervention a lieu
            $table->foreignId('etapes_circuits_id')
                  ->constrained('etapes_circuits')
                  ->cascadeOnDelete();

            // Type d’intervention
            $table->string('intervention_type');
            // avis | retour_conditionne | validation | observation | rejet

            // Statut
            $table->string('status')->default('en_attente');
            // en_attente | valide | rejete

            // Contenu / observation
            $table->text('comment')->nullable();

            // Qui a fait l’intervention
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interventions');
    }
};
