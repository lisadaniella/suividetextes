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

    /**
     * Vérifier le matricule d'une institution (accès espace ministère)
     * Requête publique : POST /api/institutions/verify-matricule
     */
    public function verifyMatricule(HttpRequest $request)
    {
        $request->validate([
            'institution_id' => 'required|integer|exists:institutions,id',
            'matricule' => 'required|string',
        ]);

        $mat = trim((string) $request->input('matricule'));
        $institution = Institution::with('accessCode')->find($request->integer('institution_id'));

        if (! $institution || ! $institution->accessCode || ! $institution->accessCode->is_active) {
            return $this->errorResponse('Matricule invalide', 404);
        }

        if (! Hash::check($mat, $institution->accessCode->code_hash)) {
            return $this->errorResponse('Matricule invalide', 404);
        }

        $accessToken = Str::random(64);
        $expiresAt = now()->addMinutes(15);

        Cache::put("institution_access:{$accessToken}", [
            'institution_id' => $institution->id,
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);

        return $this->successResponse([
            'institution' => [
                'id' => $institution->id,
                'nom' => $institution->nom,
                'sigle' => $institution->sigle,
            ],
            'access_token' => $accessToken,
            'expires_at' => $expiresAt->toIso8601String(),
        ], 200);
    }
}
