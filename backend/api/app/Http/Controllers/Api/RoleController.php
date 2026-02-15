<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use App\Http\Requests\RoleRequest as Request;

class RoleController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Role::all());
    }

    public function show($id)
    {
        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Role)->getFillable());
        $item = Role::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Role::find($id);
        if (! $item) {
            return $this->errorResponse('Role not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
