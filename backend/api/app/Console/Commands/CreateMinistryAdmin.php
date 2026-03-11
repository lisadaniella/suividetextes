<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CreateMinistryAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-ministry-admin {--email=} {--password=} {--institution_id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crée un administrateur pour un ministère spécifique';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Récupérer les paramètres (interactif)
        $email = $this->option('email') ?: $this->ask('Email de l\'administrateur ministère');
        $password = $this->option('password') ?: $this->secret('Mot de passe');
        $institutionId = $this->option('institution_id') ?: $this->ask('ID de l\'institution/ministère');

        if (empty($email) || empty($password) || empty($institutionId)) {
            $this->error('Email, mot de passe et ID institution sont requis.');
            return Command::FAILURE;
        }

        // Vérifier que l'institution existe
        $institution = DB::table('institutions')->where('id', $institutionId)->first();
        if (!$institution) {
            $this->error("Institution avec l'ID {$institutionId} n'existe pas.");
            return Command::FAILURE;
        }

        // Créer ou récupérer le rôle 'admin_ministere'
        $adminRole = DB::table('roles')->where('nom', 'admin_ministere')->first();
        if (!$adminRole) {
            $roleId = DB::table('roles')->insertGetId([
                'nom' => 'admin_ministere',
                'description' => 'Administrateur d\'un ministère/institution',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $roleId = $adminRole->id;
        }

        // Vérifier si l'email existe déjà
        if (User::where('email', $email)->exists()) {
            $this->error("Un utilisateur avec cet email existe déjà.");
            return Command::FAILURE;
        }

        // Créer l'utilisateur
        try {
            $user = User::create([
                'nom' => $this->ask('Nom'),
                'prenom' => $this->ask('Prénom'),
                'email' => $email,
                'password' => Hash::make($password),
                'institution_id' => $institutionId,
                'role_id' => $roleId,
                'is_supra_admin' => false,
            ]);

            $this->info("Admin pour {$institution->nom} créé avec succès : {$email}");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Erreur : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
