<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Requests\UserRequest as Request;

class UserController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(User::all());
    }

    public function show($id)
    {
        $item = User::find($id);
        if (! $item) {
            return $this->errorResponse('User not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new User)->getFillable());
        if (isset($data['password'])) {
            // Le hash est géré par les casts du modèle (password attribute cast)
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
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = User::find($id);
        if (! $item) {
            return $this->errorResponse('User not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
