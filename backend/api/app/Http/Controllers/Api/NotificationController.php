<?php

namespace App\Http\Controllers\Api;

use App\Models\Notification;
use App\Http\Requests\NotificationRequest as Request;

class NotificationController extends BaseApiController
{
    public function index()
    {
        $query = Notification::query();

        if (! $this->isSuperAdmin()) {
            $currentUser = $this->currentUser();
            if (! $currentUser) {
                return $this->successResponse([]);
            }

            $query->where('user_id', $currentUser->id);
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = Notification::find($id);
        if (! $item) {
            return $this->errorResponse('Notification not found', 404);
        }

        if (! $this->canAccessNotification($item)) {
            return $this->errorResponse('Accès refusé à cette notification.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer une notification.', 403);
        }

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

        if (! $this->canAccessNotification($item)) {
            return $this->errorResponse('Accès refusé à cette notification.', 403);
        }

        $data = $this->isSuperAdmin()
            ? $request->only($item->getFillable())
            : $request->only(['is_read']);

        $item->update($data);
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une notification.', 403);
        }

        $item = Notification::find($id);
        if (! $item) {
            return $this->errorResponse('Notification not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
