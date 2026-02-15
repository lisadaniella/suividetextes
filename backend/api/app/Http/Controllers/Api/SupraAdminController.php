<?php

namespace App\Http\Controllers\Api;

use App\Models\Institution;
use App\Models\InstitutionSupraAdmin;
use App\Models\Role;
use App\Models\RoleUserInstitution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupraAdminController extends BaseApiController
{
    /**
     * Promouvoir un utilisateur en supra-admin (unique par institution)
     */
    public function promote(Request $request, Institution $institution)
    {
        $this->authorizeSupra($institution);

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::find($data['user_id']);
        if (! $user) {
            return $this->errorResponse('Utilisateur introuvable', 404);
        }

        // Vérifier que l'utilisateur appartient bien à l'institution
        if ($user->institution_id !== $institution->id) {
            return $this->errorResponse('L\'utilisateur n\'appartient pas à cette institution', 422);
        }

        // Vérifier s'il existe déjà un supra-admin
        $existing = InstitutionSupraAdmin::where('institution_id', $institution->id)->first();
        if ($existing && $existing->user_id !== $user->id) {
            return $this->errorResponse('Un supra-admin existe déjà pour cette institution', 422);
        }

        // Utiliser une transaction pour atomicité
        return DB::transaction(function () use ($user, $institution, $existing) {
            if (! $existing) {
                InstitutionSupraAdmin::create([
                    'institution_id' => $institution->id,
                    'user_id' => $user->id,
                    'promoted_by' => auth()->id(),
                ]);
            }

            $user->is_supra_admin = true;
            $user->save();

            return $this->successResponse($user);
        });
    }

    /**
     * Démouvoir un supra-admin
     */
    public function demote(Request $request, Institution $institution)
    {
        $this->authorizeSupra($institution);

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::find($data['user_id']);
        if (! $user) {
            return $this->errorResponse('Utilisateur introuvable', 404);
        }

        if ($user->institution_id !== $institution->id) {
            return $this->errorResponse('L\'utilisateur n\'appartient pas à cette institution', 422);
        }

        return DB::transaction(function () use ($user, $institution) {
            InstitutionSupraAdmin::where('institution_id', $institution->id)
                ->where('user_id', $user->id)
                ->delete();

            $user->is_supra_admin = false;
            $user->save();

            return $this->successResponse($user);
        });
    }

    /**
     * Assigner un rôle à un utilisateur dans l'institution
     */
    public function assignRole(Request $request, Institution $institution)
    {
        $this->authorizeSupra($institution);

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        $user = User::find($data['user_id']);
        $role = Role::find($data['role_id']);

        if (! $user || ! $role) {
            return $this->errorResponse('Utilisateur ou rôle introuvable', 404);
        }

        if ($user->institution_id !== $institution->id) {
            return $this->errorResponse('L\'utilisateur n\'appartient pas à cette institution', 422);
        }

        // Utiliser une transaction
        return DB::transaction(function () use ($user, $role, $institution) {
            RoleUserInstitution::updateOrCreate(
                ['user_id' => $user->id, 'institution_id' => $institution->id],
                [
                    'role_id' => $role->id,
                    'granted_by' => auth()->id(),
                ]
            );

            // Mettre à jour aussi le champ role_id sur user (pour compatibilité)
            $user->role_id = $role->id;
            $user->save();

            return $this->successResponse($user);
        });
    }

    /**
     * Révoquer le rôle d'un utilisateur
     */
    public function revokeRole(Request $request, Institution $institution)
    {
        $this->authorizeSupra($institution);

        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::find($data['user_id']);
        if (! $user) {
            return $this->errorResponse('Utilisateur introuvable', 404);
        }

        if ($user->institution_id !== $institution->id) {
            return $this->errorResponse('L\'utilisateur n\'appartient pas à cette institution', 422);
        }

        return DB::transaction(function () use ($user, $institution) {
            RoleUserInstitution::where('user_id', $user->id)
                ->where('institution_id', $institution->id)
                ->delete();

            $user->role_id = null;
            $user->save();

            return $this->successResponse($user);
        });
    }

    /**
     * Vérifie que l'utilisateur authentifié est supra-admin de l'institution ciblée
     */
    protected function authorizeSupra(Institution $institution)
    {
        $me = auth()->user();
        if (! $me) {
            abort(401, 'Authentification requise');
        }

        // Vérifier via table institution_supra_admins OU via flag is_supra_admin
        $supraAdmin = InstitutionSupraAdmin::where('institution_id', $institution->id)
            ->where('user_id', $me->id)
            ->first();

        // Accepter si dans la table OU si is_supra_admin = true
        if (! $supraAdmin && ! $me->is_supra_admin) {
            abort(403, 'Action non autorisée');
        }
    }
}

