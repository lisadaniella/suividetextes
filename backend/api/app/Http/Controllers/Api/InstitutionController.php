<?php

namespace App\Http\Controllers\Api;

use App\Models\Institution;
use App\Http\Requests\InstitutionRequest as Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InstitutionController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Institution::all());
    }

    public function show($id)
    {
        $item = Institution::find($id);
        if (! $item) {
            return $this->errorResponse('Institution not found', 404);
        }

        if (! $this->canAccessInstitutionId((int) $item->id)) {
            return $this->errorResponse('Accès refusé à cette institution.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer une institution.', 403);
        }

        $data = $request->only((new Institution)->getFillable());
        $item = Institution::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier une institution.', 403);
        }

        $item = Institution::find($id);
        if (! $item) {
            return $this->errorResponse('Institution not found', 404);
        }

        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une institution.', 403);
        }

        $item = Institution::find($id);
        if (! $item) {
            return $this->errorResponse('Institution not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }

}
