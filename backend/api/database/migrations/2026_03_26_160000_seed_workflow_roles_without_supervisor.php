<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->insertOrIgnore([
            [
                'nom' => 'Initiateur du texte',
                'description' => 'Cree et soumet un texte avec ses documents, sans validation d etape.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Redacteur / Charge de traitement',
                'description' => 'Modifie le contenu du texte uniquement sur les etapes qui lui appartiennent.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Validateur',
                'description' => 'Valide ou rejette une etape et peut renvoyer en arriere.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Observateur',
                'description' => 'Lecture seule pour suivi de l evolution des textes.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Signataire',
                'description' => 'Validation finale et signature officielle du document.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('roles')
            ->whereRaw('LOWER(nom) LIKE ?', ['%superviseur%'])
            ->orWhereRaw('LOWER(nom) LIKE ?', ['%responsable de service%'])
            ->delete();
    }

    public function down(): void
    {
        DB::table('roles')
            ->whereIn('nom', [
                'Initiateur du texte',
                'Redacteur / Charge de traitement',
                'Validateur',
                'Observateur',
                'Signataire',
            ])
            ->delete();
    }
};
