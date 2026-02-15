<?php

namespace App\Http\Controllers\Api;

use App\Models\Circuit;
use App\Http\Requests\CircuitRequest as Request;

class CircuitController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Circuit::all());
    }

    public function show($id)
    {
        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Circuit)->getFillable());
        $item = Circuit::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
