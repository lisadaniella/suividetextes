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
    protected $signature = 'user:create-super-admin';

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
        // Récupérer les informations dans l'environnement
        $fullName = env('SUPERADMIN_NAME');
        $email = env('SUPERADMIN_EMAIL');
        $password = env('SUPERADMIN_PASSWORD');

        if (empty($fullName) || empty($email) || empty($password)) {
            $this->error('Variables d\'environnement SUPERADMIN_NAME, _EMAIL et _PASSWORD doivent être définies.');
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

        // Supprimer tout super admin existant
        DB::table('users')
            ->whereIn('role_id', [DB::table('roles')->where('nom', 'super_admin')->pluck('id')])
            ->delete();

        // Créer l'utilisateur super admin
        try {
            $user = User::create([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'password' => Hash::make($password),
                'role_id' => $roleId,
            ]);

            $this->info("Super administrateur \"{$fullName}\" ({$email}) créé avec succès.");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Échec lors de la création du SuperAdmin : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
