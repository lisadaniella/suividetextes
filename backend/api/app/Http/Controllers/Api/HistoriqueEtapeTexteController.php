<?php

namespace App\Http\Controllers\Api;

use App\Models\HistoriqueEtapeTexte;
use App\Http\Requests\HistoriqueEtapeTexteRequest as Request;

class HistoriqueEtapeTexteController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(HistoriqueEtapeTexte::all());
    }

    public function show($id)
    {
        $item = HistoriqueEtapeTexte::find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new HistoriqueEtapeTexte)->getFillable());
        $item = HistoriqueEtapeTexte::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = HistoriqueEtapeTexte::find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = HistoriqueEtapeTexte::find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
