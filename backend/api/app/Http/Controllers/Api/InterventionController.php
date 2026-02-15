<?php

namespace App\Http\Controllers\Api;

use App\Models\Intervention;
use App\Http\Requests\InterventionRequest as Request;

class InterventionController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Intervention::all());
    }

    public function show($id)
    {
        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Intervention)->getFillable());
        $item = Intervention::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
