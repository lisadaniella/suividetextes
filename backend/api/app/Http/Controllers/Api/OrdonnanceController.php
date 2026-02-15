<?php

namespace App\Http\Controllers\Api;

use App\Models\Ordonnance;
use App\Http\Requests\OrdonnanceRequest as Request;

class OrdonnanceController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Ordonnance::all());
    }

    public function show($id)
    {
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Ordonnance)->getFillable());
        $item = Ordonnance::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
