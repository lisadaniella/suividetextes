<?php

namespace App\Http\Controllers\Api;

use App\Models\Ordonnance;
use App\Models\EtapeCircuit;
use App\Models\HistoriqueEtapeTexte;
use App\Http\Requests\OrdonnanceRequest as Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrdonnanceController extends BaseApiController
{
    public function index()
    {
        // Tous les utilisateurs authentifiés voient tous les textes.
        // Les actions (valider, retour) restent filtrées par rôle/étape.
        return $this->successResponse(Ordonnance::orderBy('created_at', 'desc')->get());
    }

    public function show($id)
    {
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if (! $this->canAccessTextByWorkflow(
            'ordonnance',
            (int) $item->id,
            $item->institution_id ? (int) $item->institution_id : null,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Accès refusé à cette ordonnance.', 403);
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $user = $this->currentUser();
        $roleName = $this->normalizeRoleName($user?->role?->nom ?? null);
        if ($roleName !== '' && str_contains($roleName, 'observateur')) {
            return $this->errorResponse('Rôle Observateur en lecture seule : création de texte interdite.', 403);
        }

        $data = $request->only((new Ordonnance)->getFillable());

        // The UI does not always send an ordinance number at creation time.
        if (empty($data['numero_ordonnance'])) {
            do {
                $candidate = 'ORD-' . now()->format('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            } while (Ordonnance::where('numero_ordonnance', $candidate)->exists());

            $data['numero_ordonnance'] = $candidate;
        }

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->errorResponse('Votre compte n\'est rattaché à aucune institution.', 403);
            }
            $data['institution_id'] = $institutionId;
            $data['etat'] = $data['etat'] ?? 'en_cours';
        } else {
            if (empty($data['institution_id'])) {
                return $this->errorResponse('Veuillez sélectionner l\'institution initiatrice.', 422);
            }
            $data['etat'] = $data['etat'] ?? 'en_cours';
        }

        // Résolution du circuit pour tous les profils (super admin inclus)
        if (empty($data['circuit_id'])) {
            $circuit = \App\Models\Circuit::where('type_texte', 'ordonnance')->where('actif', true)->first();
            if ($circuit) {
                $data['circuit_id'] = $circuit->id;
            }
        }

        if (empty($data['circuit_id'])) {
            return $this->errorResponse('Aucun circuit actif pour le type ordonnance.', 422);
        }

        return DB::transaction(function () use ($data, $request) {
            $item = Ordonnance::create($data);

            // Auto-valider l'étape d'initiation (étape 1) dès la création du texte,
            // afin que le circuit passe immédiatement à l'étape 2 (institution suivante).
            if ($item->circuit_id) {
                $firstStep = EtapeCircuit::where('circuit_id', $item->circuit_id)
                    ->orderBy('ordre')
                    ->first();
                if ($firstStep) {
                    HistoriqueEtapeTexte::create([
                        'texte_type'       => 'ordonnance',
                        'texte_id'         => $item->id,
                        'etape_circuit_id' => $firstStep->id,
                        'statut'           => 'valide',
                        'commentaire'      => 'Texte initié.',
                        'user_id'          => auth()->id(),
                    ]);

                    $this->attachInitiationDocuments($request, 'App\\Models\\Ordonnance', (int) $item->id, (int) $firstStep->id);

                    $totalSteps = $this->getTotalSteps((int) $item->circuit_id);
                    $this->notifyCircuitProgress(
                        (int) $item->circuit_id, 'ordonnance', $item->id,
                        $item->objet ?? 'Sans titre', 1, $totalSteps
                    );
                }
            }

            return $this->successResponse($item, 201);
        });
    }

    public function retour(HttpRequest $request, $id)
    {
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if (! $this->canActOnActiveWorkflowStep(
            'ordonnance',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Cette étape n\'est plus active pour votre institution. L\'ordonnance a déjà avancé dans le circuit. Une nouvelle action ne sera possible qu\'en cas de retour.', 403);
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
            $completedCount = $this->getCompletedStepCount('ordonnance', $item->id);
            if ($completedCount === 0) {
                if ($item->institution_id) {
                    $this->notifyInstitutionUsers(
                        (int) $item->institution_id,
                        'Votre texte a été retourné',
                        "Votre ordonnance « {$item->objet} » vous a été retournée pour correction. Motif indiqué : {$commentaire}",
                        'ordonnance',
                        $item->id
                    );
                }
            } else {
                $prevStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount - 1);
                if ($prevStep?->institution_id) {
                    $this->notifyInstitutionUsers(
                        (int) $prevStep->institution_id,
                        'Un texte vous a été retourné pour révision',
                        "L'ordonnance « {$item->objet} » a été retournée à l'étape précédente. Motif : {$commentaire}",
                        'ordonnance',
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
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if (Str::lower((string) $item->etat) !== 'retour') {
            return $this->errorResponse('Cette action est autorisée uniquement après un rejet (retour).', 409);
        }

        if (! $this->canSubmitCorrectionForReturn(
            'ordonnance',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null,
            $item->institution_id ? (int) $item->institution_id : null
        )) {
            return $this->errorResponse('Seule l\'institution qui doit corriger ce texte peut le renvoyer.', 403);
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
            $completedCount = $this->getCompletedStepCount('ordonnance', $item->id);
            $activeStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount);
            if ($activeStep?->institution_id) {
                $this->notifyInstitutionUsers(
                    (int) $activeStep->institution_id,
                    'Un texte corrigé attend votre validation',
                    "L'initiateur a apporté les corrections demandées sur l'ordonnance « {$item->objet} ». Le texte est de nouveau prêt pour votre examen.",
                    'ordonnance',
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
        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if ($item->etat === 'publie') {
            return $this->errorResponse('Ce texte a déjà été adopté au Journal Officiel. Le circuit est terminé, aucune action supplémentaire n\'est possible.', 409);
        }

        if (in_array($item->etat, ['en_attente_adoption', 'non_adopte'], true)) {
            return $this->errorResponse('Toutes les étapes de ce texte ont déjà été validées. Il est en attente de la décision finale d\'adoption.', 409);
        }

        if (! $this->canActOnActiveWorkflowStep(
            'ordonnance',
            (int) $item->id,
            $item->circuit_id ? (int) $item->circuit_id : null
        )) {
            return $this->errorResponse('Cette étape n\'est plus active pour votre institution. L\'ordonnance a déjà avancé dans le circuit. Une nouvelle action ne sera possible qu\'en cas de retour.', 403);
        }

        $contenu = $request->input('contenu');
        if (is_string($contenu) && trim($contenu) !== '') {
            $item->contenu = trim($contenu);
        }

        $totalSteps = 0;
        $completedCount = 0;
        if ($item->circuit_id) {
            $totalSteps = EtapeCircuit::where('circuit_id', $item->circuit_id)->count();
            $completedCount = HistoriqueEtapeTexte::where('texte_type', 'ordonnance')
                ->where('texte_id', $item->id)
                ->where('statut', 'valide')
                ->count();
        }

        // Guard : bloquer la re-validation d'une étape déjà validée (même pour le super admin)
        if ($item->circuit_id) {
            $activeStep = $this->getStepAtIndex((int) $item->circuit_id, $completedCount);
            if ($activeStep && HistoriqueEtapeTexte::where('texte_type', 'ordonnance')
                ->where('texte_id', $item->id)
                ->where('etape_circuit_id', $activeStep->id)
                ->where('statut', 'valide')
                ->exists()) {
                return $this->errorResponse('Cette étape a déjà été validée. Le circuit a progressé.', 409);
            }
        }

        $commentaire = trim((string) $request->input('commentaire', 'Étape validée.'));
        $this->createHistoriqueEntry($item, 'valide', $commentaire, $request->input('etape_circuit_id'));
        $completedCount++;

        if ($totalSteps > 0 && $completedCount >= $totalSteps) {
            $item->etat = 'en_attente_adoption';
        } elseif ($item->etat !== 'en_cours') {
            $item->etat = 'en_cours';
        }
        $item->save();

        // Notifier toutes les institutions du circuit de la progression
        if ($item->circuit_id && $totalSteps > 0) {
            $this->notifyCircuitProgress(
                (int) $item->circuit_id, 'ordonnance', $item->id,
                $item->objet ?? 'Sans titre', $completedCount, $totalSteps
            );
        }

        $message = ($totalSteps > 0 && $completedCount >= $totalSteps)
            ? 'Toutes les étapes ont été validées. Le texte est en attente de la décision finale d\'adoption.'
            : 'Étape validée. Le texte avance au prochain jalon.';

        return $this->successResponse(['message' => $message, 'data' => $item]);
    }

    /**
     * Publication définitive au Journal Officiel, après décision finale du
     * gouvernement. Réservé au super-admin, uniquement depuis l'état
     * 'en_attente_adoption' (toutes les étapes du circuit validées).
     */
    public function publier($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut publier ce texte.', 403);
        }

        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if ($item->etat !== 'en_attente_adoption') {
            return $this->errorResponse('Ce texte n\'est pas en attente de décision finale d\'adoption.', 409);
        }

        $item->etat = 'publie';
        $item->date_publication = now()->toDateString();
        $item->save();

        if ($item->institution_id) {
            $this->notifyInstitutionUsers(
                (int) $item->institution_id,
                'Votre texte a été publié',
                "L'ordonnance « {$item->objet} » a été officiellement publiée au Journal Officiel.",
                'ordonnance',
                $item->id
            );
        }

        return $this->successResponse(['message' => 'Texte publié au Journal Officiel.', 'data' => $item]);
    }

    /**
     * Marque un texte comme définitivement non adopté après décision du
     * gouvernement, alors même que toutes les étapes du circuit ont été
     * validées. Réservé au super-admin, uniquement depuis l'état
     * 'en_attente_adoption'.
     */
    public function marquerNonAdopte(HttpRequest $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut marquer ce texte comme non adopté.', 403);
        }

        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }

        if ($item->etat !== 'en_attente_adoption') {
            return $this->errorResponse('Ce texte n\'est pas en attente de décision finale d\'adoption.', 409);
        }

        $item->etat = 'non_adopte';
        $item->save();

        $commentaire = trim((string) $request->input('commentaire', ''));
        if ($item->institution_id) {
            $motif = $commentaire !== '' ? " Motif : {$commentaire}" : '';
            $this->notifyInstitutionUsers(
                (int) $item->institution_id,
                'Votre texte n\'a pas été adopté',
                "L'ordonnance « {$item->objet} » a franchi toutes les étapes du circuit mais n'a pas été adoptée par le gouvernement.{$motif}",
                'ordonnance',
                $item->id
            );
        }

        return $this->successResponse(['message' => 'Texte marqué comme non adopté.', 'data' => $item]);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier une ordonnance.', 403);
        }

        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer une ordonnance.', 403);
        }

        $item = Ordonnance::find($id);
        if (! $item) {
            return $this->errorResponse('Ordonnance not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }

    private function createHistoriqueEntry(Ordonnance $item, string $statut, string $commentaire, $etapeCircuitId = null): void
    {
        $stepId = null;

        if ($item->circuit_id) {
            $activeStep = $this->getStepAtIndex(
                (int) $item->circuit_id,
                $this->getCompletedStepCount('ordonnance', (int) $item->id)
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
            'texte_type' => 'ordonnance',
            'texte_id' => $item->id,
            'etape_circuit_id' => $stepId,
            'statut' => $statut,
            'commentaire' => $commentaire,
            'user_id' => auth()->id(),
        ]);
    }
}
