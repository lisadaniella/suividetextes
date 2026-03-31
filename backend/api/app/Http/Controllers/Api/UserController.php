<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use App\Models\User;
use App\Http\Requests\UserRequest as Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UserController extends BaseApiController
{
    public function activity()
    {
        if (! $this->isSuperAdmin() && ! $this->isEntityAdminCurrentUser()) {
            return $this->errorResponse('Accès refusé. Cette section est réservée aux administrateurs d entité.', 403);
        }

        $query = User::query()
            ->leftJoin('institutions', 'institutions.id', '=', 'users.institution_id')
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->leftJoin('personal_access_tokens', function ($join) {
                $join->on('personal_access_tokens.tokenable_id', '=', 'users.id')
                    ->where('personal_access_tokens.tokenable_type', '=', User::class);
            });

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->successResponse([]);
            }

            $query
                ->where('users.institution_id', $institutionId)
                ->where('users.is_supra_admin', false);
        }

        $activity = $query
            ->groupBy(
                'users.id',
                'users.nom',
                'users.prenom',
                'users.email',
                'users.last_login_ip',
                'users.last_login_at',
                'users.is_supra_admin',
                'institutions.nom',
                'roles.nom'
            )
            ->selectRaw(
                'users.id,
                users.nom,
                users.prenom,
                users.email,
                users.last_login_ip,
                users.last_login_at,
                users.is_supra_admin,
                institutions.nom as institution_nom,
                roles.nom as role_nom,
                MAX(personal_access_tokens.last_used_at) as last_activity_at'
            )
            ->orderByDesc('users.last_login_at')
            ->get()
            ->map(function ($row) {
                $lastActivityAt = $row->last_activity_at ? Carbon::parse($row->last_activity_at) : null;

                return [
                    'id' => $row->id,
                    'nom' => $row->nom,
                    'prenom' => $row->prenom,
                    'email' => $row->email,
                    'institution' => $row->institution_nom,
                    'role' => $row->role_nom,
                    'is_supra_admin' => (bool) $row->is_supra_admin,
                    'last_login_ip' => $row->last_login_ip,
                    'last_login_at' => $row->last_login_at,
                    'last_login_day' => $row->last_login_at ? Carbon::parse($row->last_login_at)->format('d/m/Y') : null,
                    'is_online' => $lastActivityAt ? $lastActivityAt->gte(now()->subMinutes(15)) : false,
                    'last_activity_at' => $row->last_activity_at,
                ];
            })
            ->values();

        return $this->successResponse($activity);
    }

    public function index()
    {
        if (! $this->isSuperAdmin() && ! $this->isEntityAdminCurrentUser()) {
            return $this->errorResponse('Accès refusé. Cette section est réservée aux administrateurs d entité.', 403);
        }

        $query = User::query();

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->successResponse([]);
            }

            $query
                ->where('institution_id', $institutionId)
                ->where('is_supra_admin', false);
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = User::find($id);
        if (! $item) {
            return $this->errorResponse('User not found', 404);
        }

        if (! $this->canManageUser($item)) {
            return $this->errorResponse('Accès refusé à cet utilisateur.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin() && ! $this->isEntityAdminCurrentUser()) {
            return $this->errorResponse('Accès refusé. Seuls les administrateurs d entité peuvent créer des comptes.', 403);
        }

        $data = $request->only((new User)->getFillable());

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->errorResponse('Votre compte n est rattaché à aucune institution.', 403);
            }

            $data['institution_id'] = $institutionId;
            $data['is_supra_admin'] = false;

            if ($this->isSuperRoleId(isset($data['role_id']) ? (int) $data['role_id'] : null)) {
                return $this->errorResponse('Vous ne pouvez pas attribuer un rôle super admin.', 403);
            }
        }

        if (isset($data['password'])) {
            // Le hash est géré par les casts du modèle (password attribute cast)
        }

        $institutionId = isset($data['institution_id']) ? (int) $data['institution_id'] : null;
        $roleId = isset($data['role_id']) ? (int) $data['role_id'] : null;

        if ($this->isUniqueWorkflowRoleForInstitution($roleId, $institutionId)
            && $this->isRoleAlreadyAssignedInInstitution($roleId, $institutionId, null)) {
            return $this->errorResponse('Ce rôle est déjà attribué à une autre personne dans cette institution.', 422);
        }

        $item = User::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = User::find($id);
        if (! $item) {
            return $this->errorResponse('User not found', 404);
        }

        if (! $this->canManageUser($item)) {
            return $this->errorResponse('Accès refusé à cet utilisateur.', 403);
        }

        $data = $request->only($item->getFillable());

        if (! $this->isSuperAdmin()) {
            unset($data['is_supra_admin']);
            $data['institution_id'] = $item->institution_id;

            if ($this->isSuperRoleId(isset($data['role_id']) ? (int) $data['role_id'] : null)) {
                return $this->errorResponse('Vous ne pouvez pas attribuer un rôle super admin.', 403);
            }
        }

        $institutionId = isset($data['institution_id']) ? (int) $data['institution_id'] : ($item->institution_id ? (int) $item->institution_id : null);
        $roleId = isset($data['role_id']) ? (int) $data['role_id'] : ($item->role_id ? (int) $item->role_id : null);

        DB::transaction(function () use ($item, $data, $roleId, $institutionId): void {
            if ($this->isUniqueWorkflowRoleForInstitution($roleId, $institutionId)) {
                $conflictingUser = $this->findRoleHolderInInstitution($roleId, $institutionId, (int) $item->id);

                if ($conflictingUser) {
                    // Libère automatiquement le rôle unique (ex: Initiateur) avant réattribution.
                    $conflictingUser->role_id = null;
                    $conflictingUser->save();
                }
            }

            $item->update($data);
        });

        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = User::find($id);
        if (! $item) {
            return $this->errorResponse('User not found', 404);
        }

        if ((int) $item->id === (int) $this->currentUser()?->id) {
            return $this->errorResponse('Vous ne pouvez pas supprimer votre propre compte.', 422);
        }

        if (! $this->canManageUser($item)) {
            return $this->errorResponse('Accès refusé à cet utilisateur.', 403);
        }

        $item->delete();
        return $this->successResponse(null, 204);
    }

    private function isUniqueWorkflowRoleForInstitution(?int $roleId, ?int $institutionId): bool
    {
        if (! $roleId || ! $institutionId) {
            return false;
        }

        $role = Role::find($roleId);
        if (! $role) {
            return false;
        }

        $normalized = mb_strtolower(trim((string) $role->nom));

        return str_contains($normalized, 'initiateur')
            || str_contains($normalized, 'redacteur')
            || str_contains($normalized, 'charge de traitement')
            || str_contains($normalized, 'validateur')
            || str_contains($normalized, 'observateur')
            || str_contains($normalized, 'signataire');
    }

    private function isRoleAlreadyAssignedInInstitution(int $roleId, int $institutionId, ?int $exceptUserId): bool
    {
        return $this->findRoleHolderInInstitution($roleId, $institutionId, $exceptUserId) !== null;
    }

    private function findRoleHolderInInstitution(int $roleId, int $institutionId, ?int $exceptUserId): ?User
    {
        $query = User::query()
            ->where('institution_id', $institutionId)
            ->where('role_id', $roleId)
            ->where('is_supra_admin', false);

        if ($exceptUserId) {
            $query->where('id', '!=', $exceptUserId);
        }

        return $query->first();
    }
}
