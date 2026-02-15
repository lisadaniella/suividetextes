<?php

namespace App\Http\Controllers\Api;

use App\Models\EtapeCircuit;
use App\Http\Requests\EtapeCircuitRequest as Request;

class EtapeCircuitController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(EtapeCircuit::all());
    }

    public function show($id)
    {
        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new EtapeCircuit)->getFillable());
        $item = EtapeCircuit::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
