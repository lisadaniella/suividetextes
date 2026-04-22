<?php

namespace App\Http\Controllers\Api;

use App\Models\Decret;
use App\Models\EtapeCircuit;
use App\Models\HistoriqueEtapeTexte;
use App\Http\Requests\DecretRequest as Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Str;

class DecretController extends BaseApiController
{
    public function index()
    {
        // Tous les utilisateurs authentifiés voient tous les textes.
        // Les actions (valider, retour) restent filtrées par rôle/étape.
        return $this->successResponse(Decret::orderBy('created_at', 'desc')->get());
    }

    public function show($id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'decret',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cet arrêté.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Decret)->getFillable());

        // The UI does not always send an arrete number at creation time.
        if (empty($data['numero_decret'])) {
            do {
                $candidate = 'DEC-' . now()->format('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            } while (Decret::where('numero_decret', $candidate)->exists());

            $data['numero_decret'] = $candidate;
        }

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->errorResponse('Votre compte n\'est rattaché à aucune institution.', 403);
            }
            $data['institution_id'] = $institutionId;
            $data['etat'] = $data['etat'] ?? 'en_cours';

            if (empty($data['circuit_id'])) {
                $circuit = \App\Models\Circuit::where('type_texte', 'decret')->where('actif', true)->first();
                if ($circuit) {
                    $data['circuit_id'] = $circuit->id;
                }
            }
        }

        if (empty($data['circuit_id'])) {
            return $this->errorResponse('Aucun circuit actif pour le type arrêté.', 422);
        }

        $item = Decret::create($data);
        return $this->successResponse($item, 201);
    }

    public function retour(HttpRequest $request, $id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }

        if (! $this->canActOnActiveWorkflowStep(
            'decret',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Cette étape n\'est plus active pour votre institution. L\'arrêté a déjà avancé dans le circuit. Une nouvelle action ne sera possible qu\'en cas de retour.', 403);
        }

        $commentaire = trim((string) $request->input('commentaire', ''));
        if ($commentaire === '') {
            return $this->errorResponse('Un commentaire est obligatoire pour effectuer un retour.', 422);
        }

        $item->etat = 'retour';
        $item->save();

        $this->createHistoriqueEntry($item, 'rejete', $commentaire, $request->input('etape_circuit_id'));

        // Notification : retour vers l'initiateur (étape 0) ou l'étape précédente
        if ($item->circuit_id) {
            $completedCount = $this->getCompletedStepCount('decret', $item->id);
            if ($completedCount === 0) {
                if ($item->institution_id) {
                    $this->notifyInstitutionUsers(
                        (int) $item->institution_id,
                        'Retour sur votre arrêté',
                        "Le validateur a retourné l'arrêté « {$item->objet} » avec la remarque : {$commentaire}",
                        'decret',
                        $item->id
                    );
                }
            } else {
                $prevStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount - 1);
                if ($prevStep?->institution_id) {
                    $this->notifyInstitutionUsers(
                        (int) $prevStep->institution_id,
                        'Retour sur un arrêté',
                        "Un retour a été effectué sur l'arrêté « {$item->objet} » : {$commentaire}",
                        'decret',
                        $item->id
                    );
                }
            }
        }

        return $this->successResponse([
            'message' => 'Retour enregistré, le dossier est gelé en attente de correction.',
            'data' => $item,
        ]);
    }

    public function corrigerRenvoyer(HttpRequest $request, $id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }

        if (Str::lower((string) $item->etat) !== 'retour') {
            return $this->errorResponse('Cette action est autorisée uniquement après un rejet (retour).', 409);
        }

        if (! $this->canActOnActiveWorkflowStep(
            'decret',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Cette étape n\'est plus active pour votre institution. L\'arrêté a déjà avancé dans le circuit. Une nouvelle action ne sera possible qu\'en cas de retour.', 403);
        }

        $contenu = $request->input('contenu');
        if (is_string($contenu) && trim($contenu) !== '') {
            $item->contenu = trim($contenu);
        }

        $item->etat = 'en_cours';
        $item->save();

        // Statut 'soumis' pour ne pas avancer l'index de l'étape active
        $commentaire = trim((string) $request->input('commentaire', 'Texte corrigé et renvoyé.'));
        $this->createHistoriqueEntry($item, 'soumis', $commentaire, $request->input('etape_circuit_id'));

        // Notification : notifier le validateur de l'étape active
        if ($item->circuit_id) {
            $completedCount = $this->getCompletedStepCount('decret', $item->id);
            $activeStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount);
            if ($activeStep?->institution_id) {
                $this->notifyInstitutionUsers(
                    (int) $activeStep->institution_id,
                    'Document corrigé à valider',
                    "L'initiateur a corrigé et renvoyé l'arrêté « {$item->objet} » pour votre validation.",
                    'decret',
                    $item->id
                );
            }
        }

        return $this->successResponse([
            'message' => 'Texte corrigé et renvoyé. Le dossier est débloqué.',
            'data' => $item,
        ]);
    }

    public function valider(HttpRequest $request, $id)
    {
        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }

        if (! $this->canActOnActiveWorkflowStep(
            'decret',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Cette étape n\'est plus active pour votre institution. L\'arrêté a déjà avancé dans le circuit. Une nouvelle action ne sera possible qu\'en cas de retour.', 403);
        }

        $contenu = $request->input('contenu');
        if (is_string($contenu) && trim($contenu) !== '') {
            $item->contenu = trim($contenu);
        }

        $totalSteps = 0;
        $completedCount = 0;
        if ($item->circuit_id) {
            $totalSteps = EtapeCircuit::where('circuit_id', $item->circuit_id)->count();
            $completedCount = HistoriqueEtapeTexte::where('texte_type', 'decret')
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

        // Notification : notifier l'institution de l'étape suivante
        if ($item->circuit_id && $completedCount < $totalSteps) {
            $nextStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount);
            if ($nextStep?->institution_id) {
                $this->notifyInstitutionUsers(
                    (int) $nextStep->institution_id,
                    'Nouveau texte à valider',
                    "L'arrêté « {$item->objet} » est maintenant à l'étape {$nextStep->nom} et attend votre validation.",
                    'decret',
                    $item->id
                );
            }
        }

        $message = ($totalSteps > 0 && $completedCount >= $totalSteps)
            ? 'Texte publié. Le circuit est complet.'
            : 'Étape validée. Le texte avance au prochain jalon.';

        return $this->successResponse(['message' => $message, 'data' => $item]);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier un arrêté.', 403);
        }

        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer un arrêté.', 403);
        }

        $item = Decret::find($id);
        if (! $item) {
            return $this->errorResponse('Arrêté introuvable.', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }

    private function createHistoriqueEntry(Decret $item, string $statut, string $commentaire, $etapeCircuitId = null): void
    {
        $stepId = null;

        if ($item->circuit_id) {
            $activeStep = $this->getStepAtIndex(
                (int) $item->circuit_id,
                $this->getCompletedStepCount('decret', (int) $item->id)
            );
            $stepId = $activeStep?->id ? (int) $activeStep->id : null;
        }

        if (! $stepId && $etapeCircuitId) {
            $stepId = (int) $etapeCircuitId;
        }

        if (! $stepId) {
            return;
        }

        HistoriqueEtapeTexte::create([
            'texte_type' => 'decret',
            'texte_id' => $item->id,
            'etape_circuit_id' => $stepId,
            'statut' => $statut,
            'commentaire' => $commentaire,
            'user_id' => auth()->id(),
        ]);
    }
}
