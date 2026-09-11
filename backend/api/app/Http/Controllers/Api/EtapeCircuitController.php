<?php

namespace App\Http\Controllers\Api;

use App\Models\EtapeCircuit;
use App\Http\Requests\EtapeCircuitRequest as Request;
use Illuminate\Support\Facades\DB;

class EtapeCircuitController extends BaseApiController
{
    public function index()
    {
        $query = EtapeCircuit::query();
        // Les agents doivent visualiser tout le circuit, même les étapes hors de leur institution.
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

        $validated = method_exists($request, 'validated') && $request->validator !== null
            ? $request->validated()
            : $request->all();

        $nouvelOrdre = $request->input('nouvelOrdre');
        if ($nouvelOrdre === null) {
            $nouvelOrdre = $request->input('ordre', $item->ordre);
        }

        $nouvelOrdre = (int) $nouvelOrdre;

        if ($nouvelOrdre === (int) $item->ordre) {
            $steps = EtapeCircuit::query()
                ->where('circuit_id', $item->circuit_id)
                ->orderBy('ordre')
                ->get();

            return $this->successResponse($steps);
        }

        DB::transaction(function () use ($item, $nouvelOrdre) {
            $ancienOrdre = (int) $item->ordre;

            $item->updateQuietly(['ordre' => 0]);

            if ($nouvelOrdre < $ancienOrdre) {
                $steps = EtapeCircuit::query()
                    ->where('circuit_id', $item->circuit_id)
                    ->whereBetween('ordre', [$nouvelOrdre, $ancienOrdre - 1])
                    ->orderBy('ordre', 'desc')
                    ->get();

                foreach ($steps as $step) {
                    $step->updateQuietly(['ordre' => (int) $step->ordre + 1]);
                }
            }

            if ($nouvelOrdre > $ancienOrdre) {
                $steps = EtapeCircuit::query()
                    ->where('circuit_id', $item->circuit_id)
                    ->whereBetween('ordre', [$ancienOrdre + 1, $nouvelOrdre])
                    ->orderBy('ordre')
                    ->get();

                foreach ($steps as $step) {
                    $step->updateQuietly(['ordre' => (int) $step->ordre - 1]);
                }
            }

            $item->refresh();
            $item->updateQuietly(['ordre' => $nouvelOrdre]);
        });

        $steps = EtapeCircuit::query()
            ->where('circuit_id', $item->circuit_id)
            ->orderBy('ordre')
            ->get();

        return $this->successResponse($steps);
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
