<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Rôles système
        Role::firstOrCreate(['nom' => 'Admin'],   ['description' => 'Administrateur système']);
        Role::firstOrCreate(['nom' => 'Manager'], ['description' => 'Gestionnaire d\'institution']);
        Role::firstOrCreate(['nom' => 'Agent'],   ['description' => 'Agent de traitement générique']);
        Role::firstOrCreate(['nom' => 'Lecteur'], ['description' => 'Lecteur consultatif / observateur']);

        // Rôles workflow législatif
        Role::firstOrCreate(['nom' => 'Initiateur'],             ['description' => 'Initie et soumet un texte depuis son ministère']);
        Role::firstOrCreate(['nom' => 'Rédacteur'],              ['description' => 'Rédige ou corrige le contenu du texte']);
        Role::firstOrCreate(['nom' => 'Chargé de traitement'],   ['description' => 'Instruit et prépare le dossier pour la prochaine étape']);
        Role::firstOrCreate(['nom' => 'Validateur'],             ['description' => 'Valide le passage à l\'étape suivante du circuit']);
        Role::firstOrCreate(['nom' => 'Signataire'],             ['description' => 'Appose la signature officielle sur le texte']);
        Role::firstOrCreate(['nom' => 'Transmetteur'],           ['description' => 'Réceptionne et transmet le dossier entre institutions (ex. SGG)']);
        Role::firstOrCreate(['nom' => 'Rapporteur'],             ['description' => 'Rédige le rapport d\'analyse et d\'avis sur le texte']);
        Role::firstOrCreate(['nom' => 'Contrôleur de légalité'], ['description' => 'Contrôle la conformité juridique avant signature']);
        Role::firstOrCreate(['nom' => 'Directeur de Publication'],['description' => 'Autorise et enregistre la publication au Journal Officiel']);
        Role::firstOrCreate(['nom' => 'Observateur'],            ['description' => 'Consulte le circuit sans pouvoir intervenir sur les étapes']);
    }
}
