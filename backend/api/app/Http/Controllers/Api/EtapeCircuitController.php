<?php

namespace App\Http\Controllers\Api;

use App\Models\EtapeCircuit;
use App\Http\Requests\EtapeCircuitRequest as Request;

class EtapeCircuitController extends BaseApiController
{
    public function index()
    {
        $query = EtapeCircuit::query();

        if (! $this->isSuperAdmin()) {
            $this->scopeToManagedInstitution($query);
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }

        if (! $this->canAccessInstitutionId($item->institution_id ? (int) $item->institution_id : null)) {
            return $this->errorResponse('Accès refusé à cette étape.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer une étape de circuit.', 403);
        }

        $data = $request->only((new EtapeCircuit)->getFillable());
        $item = EtapeCircuit::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier une étape de circuit.', 403);
        }

        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une étape de circuit.', 403);
        }

        $item = EtapeCircuit::find($id);
        if (! $item) {
            return $this->errorResponse('EtapeCircuit not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
