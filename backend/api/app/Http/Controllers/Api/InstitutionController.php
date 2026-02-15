<?php

namespace App\Http\Controllers\Api;

use App\Models\Institution;
use App\Http\Requests\InstitutionRequest as Request;
use Illuminate\Http\Request as HttpRequest;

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
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Institution)->getFillable());
        $item = Institution::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Institution::find($id);
        if (! $item) {
            return $this->errorResponse('Institution not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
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
            'matricule' => 'required|string',
        ]);

        $mat = $request->input('matricule');
        $inst = Institution::where('matricule', $mat)->first();
        if (! $inst) {
            return $this->errorResponse('Matricule invalide', 404);
        }

        // Retourner quelques informations publiques sur l'institution
        return $this->successResponse([
            'id' => $inst->id,
            'nom' => $inst->nom,
            'sigle' => $inst->sigle,
            'matricule' => $inst->matricule,
        ], 200);
    }
}
