<?php

namespace App\Http\Controllers\Api;

use App\Models\Loi;
use App\Models\EtapeCircuit;
use App\Models\HistoriqueEtapeTexte;
use App\Http\Requests\LoiRequest as Request;
use Illuminate\Http\Request as HttpRequest;

class LoiController extends BaseApiController
{
    public function index()
    {
        // Tous les utilisateurs authentifiés voient tous les textes.
        // Les actions (valider, retour) restent filtrées par rôle/étape.
        return $this->successResponse(Loi::orderBy('created_at', 'desc')->get());
    }

    public function show($id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'loi',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cette loi.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Loi)->getFillable());

        // The UI does not always send a law number at creation time.
        if (empty($data['numero_loi'])) {
            do {
                $candidate = 'LOI-' . now()->format('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            } while (Loi::where('numero_loi', $candidate)->exists());

            $data['numero_loi'] = $candidate;
        }

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->errorResponse('Votre compte n\'est rattaché à aucune institution.', 403);
            }
            $data['institution_id'] = $institutionId;
            $data['etat'] = $data['etat'] ?? 'en_cours';

            if (empty($data['circuit_id'])) {
                $circuit = \App\Models\Circuit::where('type_texte', 'loi')->where('actif', true)->first();
                if ($circuit) {
                    $data['circuit_id'] = $circuit->id;
                }
            }
        }

        if (empty($data['circuit_id'])) {
            return $this->errorResponse('Aucun circuit actif pour le type loi.', 422);
        }

        $item = Loi::create($data);
        return $this->successResponse($item, 201);
    }

    public function retour(HttpRequest $request, $id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'loi',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cette loi.', 403);
        }

        $commentaire = trim((string) $request->input('commentaire', ''));
        if ($commentaire === '') {
            return $this->errorResponse('Un commentaire est obligatoire pour effectuer un retour.', 422);
        }

        $item->etat = 'retour';
        $item->save();

        $this->createHistoriqueEntry($item, 'rejete', $commentaire, $request->input('etape_circuit_id'));

        return $this->successResponse([
            'message' => 'Retour enregistré, le dossier est gelé en attente de correction.',
            'data' => $item,
        ]);
    }

    public function corrigerRenvoyer(HttpRequest $request, $id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'loi',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cette loi.', 403);
        }

        $contenu = $request->input('contenu');
        if (is_string($contenu) && trim($contenu) !== '') {
            $item->contenu = trim($contenu);
        }

        $item->etat = 'en_cours';
        $item->save();

        $commentaire = trim((string) $request->input('commentaire', 'Texte corrigé et renvoyé.'));
        $this->createHistoriqueEntry($item, 'valide', $commentaire, $request->input('etape_circuit_id'));

        return $this->successResponse([
            'message' => 'Texte corrigé et renvoyé. Le dossier est débloqué.',
            'data' => $item,
        ]);
    }

    public function valider(HttpRequest $request, $id)
    {
        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'loi',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cette loi.', 403);
        }

        $contenu = $request->input('contenu');
        if (is_string($contenu) && trim($contenu) !== '') {
            $item->contenu = trim($contenu);
        }

        $totalSteps = 0;
        $completedCount = 0;
        if ($item->circuit_id) {
            $totalSteps = EtapeCircuit::where('circuit_id', $item->circuit_id)->count();
            $completedCount = HistoriqueEtapeTexte::where('texte_type', 'loi')
                ->where('texte_id', $item->id)
                ->where('statut', 'valide')
                ->count();
        }

        $commentaire = trim((string) $request->input('commentaire', 'Étape validée.'));
        $this->createHistoriqueEntry($item, 'valide', $commentaire, $request->input('etape_circuit_id'));
        $completedCount++;

        if ($totalSteps > 0 && $completedCount >= $totalSteps) {
            $item->etat = 'publie';
        } elseif ($item->etat !== 'en_cours') {
            $item->etat = 'en_cours';
        }
        $item->save();

        $message = ($totalSteps > 0 && $completedCount >= $totalSteps)
            ? 'Texte publié. Le circuit est complet.'
            : 'Étape validée. Le texte avance au prochain jalon.';

        return $this->successResponse(['message' => $message, 'data' => $item]);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier une loi.', 403);
        }

        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une loi.', 403);
        }

        $item = Loi::find($id);
        if (! $item) {
            return $this->errorResponse('Loi not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }

    private function createHistoriqueEntry(Loi $item, string $statut, string $commentaire, $etapeCircuitId = null): void
    {
        $stepId = $etapeCircuitId ? (int) $etapeCircuitId : null;
        if (! $stepId) {
            $stepId = EtapeCircuit::query()
                ->where('circuit_id', $item->circuit_id)
                ->orderBy('ordre')
                ->value('id');
        }

        if (! $stepId) {
            return;
        }

        HistoriqueEtapeTexte::create([
            'texte_type' => 'loi',
            'texte_id' => $item->id,
            'etape_circuit_id' => $stepId,
            'statut' => $statut,
            'commentaire' => $commentaire,
            'user_id' => auth()->id(),
        ]);
    }
}
