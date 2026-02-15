<?php

namespace App\Http\Controllers\Api;

use App\Models\Loi;
use App\Http\Requests\LoiRequest as Request;

class LoiController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Loi::all());
    }

    public function show($id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Loi)->getFillable());
        $item = Loi::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
