<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CreateSuperAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-super-admin
                            {--name= : Nom complet du super admin}
                            {--email= : Email du super admin}
                            {--password= : Mot de passe (déconseillé en CLI)}
                            {--reset-password : Réinitialiser le mot de passe si le compte existe}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crée un super administrateur initial du système';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $fullName = (string) ($this->option('name') ?: env('SUPERADMIN_NAME', ''));
        $email = (string) ($this->option('email') ?: env('SUPERADMIN_EMAIL', ''));
        $password = (string) ($this->option('password') ?: env('SUPERADMIN_PASSWORD', ''));

        if ($fullName === '') {
            $fullName = (string) $this->ask('Nom complet du super admin');
        }

        if ($email === '') {
            $email = (string) $this->ask('Email du super admin');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email invalide.');
            return Command::FAILURE;
        }

        if ($password === '') {
            $password = (string) $this->secret('Mot de passe du super admin (minimum 12 caractères)');
        }

        if (mb_strlen($password) < 12) {
            $this->error('Mot de passe trop court. Utilisez au moins 12 caractères.');
            return Command::FAILURE;
        }

        // Décomposer le nom complet en nom et prénom
        $nameParts = explode(' ', $fullName, 2);
        $nom = $nameParts[0];
        $prenom = $nameParts[1] ?? '';

        // Créer ou récupérer le rôle 'super_admin'
        $superAdminRole = DB::table('roles')
            ->where('nom', 'super_admin')
            ->first();

        if (!$superAdminRole) {
            $roleId = DB::table('roles')->insertGetId([
                'nom' => 'super_admin',
                'description' => 'Administrateur Système Principal',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $roleId = $superAdminRole->id;
        }

        try {
            $existing = User::where('email', $email)->first();

            if ($existing) {
                $existing->nom = $nom;
                $existing->prenom = $prenom;
                $existing->role_id = $roleId;
                $existing->is_supra_admin = true;
                $existing->institution_id = null;

                if ($this->option('reset-password')) {
                    $existing->password = Hash::make($password);
                }

                $existing->save();

                $this->info("Compte super admin mis à jour: {$email}");
                if (!$this->option('reset-password')) {
                    $this->line('Mot de passe conservé (utilisez --reset-password pour le modifier).');
                }
            } else {
                User::create([
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role_id' => $roleId,
                    'is_supra_admin' => true,
                    'institution_id' => null,
                ]);

                $this->info("Super administrateur créé avec succès: {$email}");
            }

            if (env('SUPERADMIN_PASSWORD')) {
                $this->warn('Conseil sécurité: retirez SUPERADMIN_PASSWORD du fichier .env après bootstrap.');
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Échec lors de la création du SuperAdmin : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
