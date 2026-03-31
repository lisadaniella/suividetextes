<?php

namespace App\Http\Controllers\Api;

use App\Models\Intervention;
use App\Http\Requests\InterventionRequest as Request;

class InterventionController extends BaseApiController
{
    public function index()
    {
        $query = Intervention::query();

        if (! $this->isSuperAdmin()) {
            $this->scopeToManagedInstitution($query, 'institutions_id');
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }

        if (! $this->canAccessInstitutionId($item->institutions_id ? (int) $item->institutions_id : null)) {
            return $this->errorResponse('Accès refusé à cette intervention.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer une intervention.', 403);
        }

        $data = $request->only((new Intervention)->getFillable());
        $item = Intervention::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier une intervention.', 403);
        }

        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une intervention.', 403);
        }

        $item = Intervention::find($id);
        if (! $item) {
            return $this->errorResponse('Intervention not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
