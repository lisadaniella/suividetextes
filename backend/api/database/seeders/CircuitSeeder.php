<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CircuitSeeder extends Seeder
{
    public function run(): void
    {
        $circuits = [
            [
                'nom'         => 'Circuit Loi',
                'type_texte'  => 'loi',
                'description' => 'Circuit de validation interministériel pour les lois',
                'actif'       => true,
            ],
            [
                'nom'         => 'Circuit Décret / Arrêté',
                'type_texte'  => 'decret',
                'description' => 'Circuit de validation interministériel pour les décrets et arrêtés',
                'actif'       => true,
            ],
            [
                'nom'         => 'Circuit Ordonnance',
                'type_texte'  => 'ordonnance',
                'description' => 'Circuit de validation interministériel pour les ordonnances',
                'actif'       => true,
            ],
        ];

        foreach ($circuits as $circuit) {
            // Évite les doublons si le seeder est relancé
            $exists = DB::table('circuits')
                ->where('type_texte', $circuit['type_texte'])
                ->where('actif', true)
                ->exists();

            if (! $exists) {
                DB::table('circuits')->insert(array_merge($circuit, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }
}
