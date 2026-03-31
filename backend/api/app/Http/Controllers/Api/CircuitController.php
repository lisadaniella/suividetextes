<?php

namespace App\Http\Controllers\Api;

use App\Models\Circuit;
use App\Http\Requests\CircuitRequest as Request;

class CircuitController extends BaseApiController
{
    public function index()
    {
        $query = Circuit::query();

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->successResponse([]);
            }

            $query->where(function ($builder) use ($institutionId) {
                $builder
                    ->whereHas('etapes', function ($stepQuery) use ($institutionId) {
                        $stepQuery->where('institution_id', $institutionId);
                    })
                    ->orWhereHas('lois', function ($textQuery) use ($institutionId) {
                        $textQuery->where('institution_id', $institutionId);
                    })
                    ->orWhereHas('decrets', function ($textQuery) use ($institutionId) {
                        $textQuery->where('institution_id', $institutionId);
                    })
                    ->orWhereHas('ordonnances', function ($textQuery) use ($institutionId) {
                        $textQuery->where('institution_id', $institutionId);
                    });
            });
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            $hasAccess = $institutionId
                && (
                    $item->etapes()->where('institution_id', $institutionId)->exists()
                    || $item->lois()->where('institution_id', $institutionId)->exists()
                    || $item->decrets()->where('institution_id', $institutionId)->exists()
                    || $item->ordonnances()->where('institution_id', $institutionId)->exists()
                );

            if (! $hasAccess) {
                return $this->errorResponse('Accès refusé à ce circuit.', 403);
            }
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer un circuit.', 403);
        }

        $data = $request->only((new Circuit)->getFillable());
        $item = Circuit::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier un circuit.', 403);
        }

        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer un circuit.', 403);
        }

        $item = Circuit::find($id);
        if (! $item) {
            return $this->errorResponse('Circuit not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
