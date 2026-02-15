<?php

namespace App\Http\Controllers\Api;

use App\Models\Decret;
use App\Http\Requests\DecretRequest as Request;

class DecretController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Decret::all());
    }

    public function show($id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Decret not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Decret)->getFillable());
        $item = Decret::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Decret not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Decret not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
