<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use App\Http\Requests\RoleRequest as Request;

class RoleController extends BaseApiController
{
    public function index()
    {
        $query = Role::query();

        if (! $this->isSuperAdmin()) {
            $query->where(function ($builder) {
                $builder
                    ->whereRaw('LOWER(nom) NOT LIKE ?', ['%super%'])
                    ->whereRaw('LOWER(nom) NOT LIKE ?', ['%supra%']);
            });
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }

        if (! $this->isSuperAdmin() && $this->isSuperRoleId((int) $item->id)) {
            return $this->errorResponse('Accès refusé à ce rôle.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer un rôle.', 403);
        }

        $data = $request->only((new Role)->getFillable());
        $item = Role::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier un rôle.', 403);
        }

        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer un rôle.', 403);
        }

        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
