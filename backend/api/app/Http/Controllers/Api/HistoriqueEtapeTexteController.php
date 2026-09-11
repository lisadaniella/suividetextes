<?php

namespace App\Http\Controllers\Api;

use App\Models\HistoriqueEtapeTexte;
use App\Models\Decret;
use App\Http\Requests\HistoriqueEtapeTexteRequest as Request;
use App\Models\EtapeCircuit;
use App\Models\Loi;
use App\Models\Ordonnance;
use Illuminate\Support\Facades\DB;

class HistoriqueEtapeTexteController extends BaseApiController
{
    public function index()
    {
        $query = HistoriqueEtapeTexte::query();

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->successResponse([]);
            }

            $accessibleCircuitIds = EtapeCircuit::query()
                ->where('institution_id', $institutionId)
                ->pluck('circuit_id')
                ->unique()
                ->values();

            // Compatibilité legacy: certains historiques stockent texte_type court
            // (decret/loi/ordonnance), d'autres en FQCN.
            $decretIds = Decret::query()
                ->where(function ($q) use ($institutionId, $accessibleCircuitIds) {
                    $q->where('institution_id', $institutionId);
                    if ($accessibleCircuitIds->isNotEmpty()) {
                        $q->orWhereIn('circuit_id', $accessibleCircuitIds);
                    }
                })
                ->pluck('id');

            $loiIds = Loi::query()
                ->where(function ($q) use ($institutionId, $accessibleCircuitIds) {
                    $q->where('institution_id', $institutionId)
                        ->orWhere('ministere_concerne_id', $institutionId);
                    if ($accessibleCircuitIds->isNotEmpty()) {
                        $q->orWhereIn('circuit_id', $accessibleCircuitIds);
                    }
                })
                ->pluck('id');

            $ordonnanceIds = Ordonnance::query()
                ->where(function ($q) use ($institutionId, $accessibleCircuitIds) {
                    $q->where('institution_id', $institutionId);
                    if ($accessibleCircuitIds->isNotEmpty()) {
                        $q->orWhereIn('circuit_id', $accessibleCircuitIds);
                    }
                })
                ->pluck('id');

            if ($decretIds->isEmpty() && $loiIds->isEmpty() && $ordonnanceIds->isEmpty()) {
                return $this->successResponse([]);
            }

            $query->where(function ($scoped) use ($decretIds, $loiIds, $ordonnanceIds) {
                if ($decretIds->isNotEmpty()) {
                    $scoped->orWhere(function ($q) use ($decretIds) {
                        $q->whereIn('texte_id', $decretIds)
                            ->whereIn(DB::raw('LOWER(texte_type)'), ['decret', strtolower(Decret::class)]);
                    });
                }

                if ($loiIds->isNotEmpty()) {
                    $scoped->orWhere(function ($q) use ($loiIds) {
                        $q->whereIn('texte_id', $loiIds)
                            ->whereIn(DB::raw('LOWER(texte_type)'), ['loi', strtolower(Loi::class)]);
                    });
                }

                if ($ordonnanceIds->isNotEmpty()) {
                    $scoped->orWhere(function ($q) use ($ordonnanceIds) {
                        $q->whereIn('texte_id', $ordonnanceIds)
                            ->whereIn(DB::raw('LOWER(texte_type)'), ['ordonnance', strtolower(Ordonnance::class)]);
                    });
                }
            });
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = HistoriqueEtapeTexte::with('text')->find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }

        if (! $this->isSuperAdmin()) {
            $text = $item->text ?? $this->resolveLegacyText($item);
            $rawType = strtolower((string) $item->texte_type);
            $texteType = str_contains($rawType, 'loi')
                ? 'loi'
                : (str_contains($rawType, 'ordonnance') ? 'ordonnance' : 'decret');

            if (! $text || ! $this->canAccessTextByWorkflow(
                $texteType,
                (int) $item->texte_id,
                $text->institution_id ? (int) $text->institution_id : null,
                $text->circuit_id ? (int) $text->circuit_id : null
            )) {
                return $this->errorResponse('Accès refusé à cet historique.', 403);
            }
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer un historique.', 403);
        }

        $data = $request->only((new HistoriqueEtapeTexte)->getFillable());
        $item = HistoriqueEtapeTexte::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier un historique.', 403);
        }

        $item = HistoriqueEtapeTexte::find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer un historique.', 403);
        }

        $item = HistoriqueEtapeTexte::find($id);
        if (! $item) {
            return $this->errorResponse('Historique not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }

    private function resolveLegacyText(HistoriqueEtapeTexte $item)
    {
        $rawType = strtolower((string) $item->texte_type);
        $textId = (int) $item->texte_id;

        if ($textId <= 0) {
            return null;
        }

        if ($rawType === 'decret' || $rawType === strtolower(Decret::class)) {
            return Decret::find($textId);
        }

        if ($rawType === 'loi' || $rawType === strtolower(Loi::class)) {
            return Loi::find($textId);
        }

        if ($rawType === 'ordonnance' || $rawType === strtolower(Ordonnance::class)) {
            return Ordonnance::find($textId);
        }

        return null;
    }
}
