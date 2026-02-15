<?php

namespace App\Http\Controllers\Api;

use App\Models\Notification;
use App\Http\Requests\NotificationRequest as Request;

class NotificationController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Notification::all());
    }

    public function show($id)
    {
        $item = Notification::find($id);
        if (! $item) {
            return $this->errorResponse('Notification not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Notification)->getFillable());
        $item = Notification::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Notification::find($id);
        if (! $item) {
            return $this->errorResponse('Notification not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Notification::find($id);
        if (! $item) {
            return $this->errorResponse('Notification not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
