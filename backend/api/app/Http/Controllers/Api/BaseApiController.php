<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Notification;
use App\Models\RoleUserInstitution;
use App\Models\Role;
use App\Models\User;
use App\Models\EtapeCircuit;
use App\Models\HistoriqueEtapeTexte;
use App\Models\Loi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BaseApiController extends Controller
{
    protected function successResponse($data = null, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function errorResponse(string $message, int $status = 404): JsonResponse
    {
        return response()->json(['error' => $message], $status);
    }

    protected function currentUser(): ?User
    {
        $user = auth()->user();
        return $user instanceof User ? $user : null;
    }

    protected function isSuperAdmin(): bool
    {
        return $this->isSuperAdminUser($this->currentUser());
    }

    protected function isSuperAdminUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ((bool) $user->is_supra_admin) {
            return true;
        }

        $user->loadMissing('role:id,nom');
        $roleName = $this->normalizeRoleName($user->role?->nom);

        return $roleName !== ''
            && (str_contains($roleName, 'super') || str_contains($roleName, 'supra'));
    }

    protected function managedInstitutionId(): ?int
    {
        $institutionId = $this->currentUser()?->institution_id;
        return $institutionId ? (int) $institutionId : null;
    }

    protected function scopeToManagedInstitution(Builder $query, string $column = 'institution_id'): Builder
    {
        if ($this->isSuperAdmin()) {
            return $query;
        }

        $institutionId = $this->managedInstitutionId();
        if (! $institutionId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($column, $institutionId);
    }

    protected function canAccessInstitutionId(?int $institutionId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $managedInstitutionId = $this->managedInstitutionId();
        return $managedInstitutionId !== null
            && $institutionId !== null
            && $managedInstitutionId === (int) $institutionId;
    }

    protected function canManageUser(User $user): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $currentUser = $this->currentUser();
        if (! $this->isEntityAdminUser($currentUser)) {
            return false;
        }

        return ! $user->is_supra_admin
            && $this->canAccessInstitutionId($user->institution_id ? (int) $user->institution_id : null);
    }

    protected function isEntityAdminCurrentUser(): bool
    {
        return $this->isEntityAdminUser($this->currentUser());
    }

    protected function isEntityAdminUser(?User $user): bool
    {
        if (! $user || $this->isSuperAdminUser($user)) {
            return false;
        }

        $user->loadMissing('role:id,nom');
        $roleName = $this->normalizeRoleName($user->role?->nom);

        if ($roleName === '') {
            return false;
        }

        $isSuperLike = str_contains($roleName, 'super') || str_contains($roleName, 'supra');
        $isEntityAdminLike = str_contains($roleName, 'admin')
            || str_contains($roleName, 'administrateur')
            || str_contains($roleName, 'manager');

        return ! $isSuperLike && $isEntityAdminLike;
    }

    protected function normalizeRoleName(?string $roleName): string
    {
        return mb_strtolower(trim((string) $roleName));
    }

    protected function canAccessNotification(Notification $notification): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $currentUser = $this->currentUser();
        return $currentUser !== null && (int) $notification->user_id === (int) $currentUser->id;
    }

    protected function canAccessTextByWorkflow(
        string $texteType,
        int $texteId,
        ?int $textInstitutionId,
        ?int $circuitId
    ): bool {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->canAccessInstitutionId($textInstitutionId)) {
            return true;
        }

        $managedInstitutionId = $this->managedInstitutionId();
        if (! $managedInstitutionId || ! $circuitId) {
            return false;
        }

        $activeStepInstitutionId = $this->activeStepInstitutionId($texteType, $texteId, $circuitId);
        return $activeStepInstitutionId !== null && $activeStepInstitutionId === $managedInstitutionId;
    }

    /**
     * Autorisation stricte d'action sur le workflow:
     * seule l'institution de l'étape active peut valider/rejeter.
     */
    protected function canActOnActiveWorkflowStep(
        string $texteType,
        int $texteId,
        ?int $circuitId
    ): bool {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $managedInstitutionId = $this->managedInstitutionId();
        if (! $managedInstitutionId || ! $circuitId) {
            return false;
        }

        $completedCount = $this->getCompletedStepCount($texteType, $texteId);
        $activeStep = $this->getStepAtIndex((int) $circuitId, $completedCount);
        $activeStepInstitutionId = $activeStep ? $this->resolveStepInstitutionId($activeStep, $texteType, $texteId) : null;

        return $activeStepInstitutionId !== null && $activeStepInstitutionId === $managedInstitutionId;
    }

    /**
     * Résout l'institution responsable d'une étape pour un texte donné.
     * Comportement standard : institution_id fixe de l'étape.
     * Comportement dynamique ('ministere_concerne') : institution choisie sur
     * le texte lui-même (lois.ministere_concerne_id), car le ministère concerné
     * varie selon le sujet de la proposition de loi plutôt que d'être fixé au
     * niveau du circuit.
     */
    protected function resolveStepInstitutionId(EtapeCircuit $step, string $texteType, int $texteId): ?int
    {
        if ($step->institution_source === 'ministere_concerne' && $texteType === 'loi') {
            $ministereConcerneId = Loi::where('id', $texteId)->value('ministere_concerne_id');
            return $ministereConcerneId ? (int) $ministereConcerneId : null;
        }

        return $step->institution_id ? (int) $step->institution_id : null;
    }

    /**
     * Autorisation pour renvoyer un texte corrigé après un rejet (retour) :
     * seule l'institution qui doit corriger peut agir, c'est-à-dire celle de
     * l'étape précédant l'étape qui a rejeté (ou l'initiateur si le rejet a eu
     * lieu dès la 1ère étape). Reprend exactement la logique utilisée par
     * retour() pour choisir le destinataire de la notification.
     */
    protected function canSubmitCorrectionForReturn(
        string $texteType,
        int $texteId,
        ?int $circuitId,
        ?int $initiatorInstitutionId
    ): bool {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $managedInstitutionId = $this->managedInstitutionId();
        if (! $managedInstitutionId) {
            return false;
        }

        $completedCount = $this->getCompletedStepCount($texteType, $texteId);

        if ($completedCount === 0) {
            return $initiatorInstitutionId !== null && $initiatorInstitutionId === $managedInstitutionId;
        }

        if (! $circuitId) {
            return false;
        }

        $prevStep = $this->getStepAtIndex((int) $circuitId, $completedCount - 1);
        $prevStepInstitutionId = $prevStep ? $this->resolveStepInstitutionId($prevStep, $texteType, $texteId) : null;

        return $prevStepInstitutionId !== null && $prevStepInstitutionId === $managedInstitutionId;
    }

    private function activeStepInstitutionId(string $texteType, int $texteId, int $circuitId): ?int
    {
        $steps = EtapeCircuit::query()
            ->where('circuit_id', $circuitId)
            ->orderBy('ordre')
            ->get(['id', 'institution_id', 'institution_source']);

        if ($steps->isEmpty()) {
            return null;
        }

        $completedCount = HistoriqueEtapeTexte::query()
            ->where('texte_type', $texteType)
            ->where('texte_id', $texteId)
            ->where('statut', 'valide')
            ->count();

        $activeIndex = min($completedCount, max($steps->count() - 1, 0));
        $activeStep = $steps->get($activeIndex);
        if (! $activeStep) {
            return null;
        }

        return $this->resolveStepInstitutionId($activeStep, $texteType, $texteId);
    }

    protected function isSuperRoleId(?int $roleId): bool
    {
        if (! $roleId) {
            return false;
        }

        $role = Role::find($roleId);
        if (! $role) {
            return false;
        }

        $normalized = Str::lower(trim((string) $role->nom));
        return str_contains($normalized, 'super') || str_contains($normalized, 'supra');
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helpers notifications & circuit
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Nombre d'étapes validées pour un texte (détermine l'étape active).
     */
    protected function getCompletedStepCount(string $texteType, int $texteId): int
    {
        return (int) HistoriqueEtapeTexte::query()
            ->where('texte_type', $texteType)
            ->where('texte_id', $texteId)
            ->where('statut', 'valide')
            ->whereNotNull('etape_circuit_id')
            ->distinct('etape_circuit_id')
            ->count('etape_circuit_id');
    }

    /**
     * Retourne l'étape du circuit à l'index donné (0-based), triée par ordre.
     */
    protected function getStepAtIndex(int $circuitId, int $index): ?EtapeCircuit
    {
        return EtapeCircuit::query()
            ->where('circuit_id', $circuitId)
            ->orderBy('ordre')
            ->skip($index)
            ->first();
    }

    /**
     * Nombre total d'étapes dans un circuit.
     */
    protected function getTotalSteps(int $circuitId): int
    {
        return (int) EtapeCircuit::where('circuit_id', $circuitId)->count();
    }

    /**
     * Notifie toutes les institutions participant au circuit lors d'une progression d'étape.
     * L'institution de la prochaine étape reçoit un message "action requise".
     * Les autres institutions du circuit reçoivent une notification "pour information".
     *
     * @param int    $circuitId      ID du circuit
     * @param string $texteType      Type du texte ('loi', 'ordonnance', 'decret')
     * @param int    $texteId        ID du texte
     * @param string $textLabel      Titre ou objet du texte (pour le message)
     * @param int    $completedCount Nombre d'étapes déjà validées après cette validation
     * @param int    $totalSteps     Nombre total d'étapes du circuit
     */
    protected function notifyCircuitProgress(
        int    $circuitId,
        string $texteType,
        int    $texteId,
        string $textLabel,
        int    $completedCount,
        int    $totalSteps
    ): void {
        $steps = EtapeCircuit::query()
            ->where('circuit_id', $circuitId)
            ->orderBy('ordre')
            ->get(['id', 'ordre', 'nom', 'institution_id', 'institution_source']);

        if ($steps->isEmpty()) {
            return;
        }

        $isFinished        = $completedCount >= $totalSteps;
        $nextStep          = $isFinished ? null : $steps->get($completedCount);
        $nextInstitutionId = $nextStep ? $this->resolveStepInstitutionId($nextStep, $texteType, $texteId) : null;

        // Institution initiatrice (étape 1)
        $firstInstitutionId = $steps->first()?->institution_id
            ? (int) $steps->first()->institution_id
            : null;

        if ($isFinished) {
            if ($firstInstitutionId) {
                $this->notifyInstitutionUsers(
                    $firstInstitutionId,
                    'Toutes les étapes ont été validées',
                    "Le {$texteType} « {$textLabel} » a franchi toutes les étapes du circuit de validation. Il est en attente de la décision finale d'adoption.",
                    $texteType,
                    $texteId
                );
            }
            $this->notifySuperAdmins(
                'Décision finale requise',
                "Le {$texteType} « {$textLabel} » a franchi toutes les étapes du circuit de validation. Une décision finale (publication ou non-adoption) est attendue.",
                $texteType,
                $texteId
            );
        } else {
            if ($nextInstitutionId) {
                $this->notifyInstitutionUsers(
                    $nextInstitutionId,
                    'Un texte attend votre validation',
                    "Le {$texteType} « {$textLabel} » vient d'arriver à votre étape de validation ({$nextStep->nom}, étape {$completedCount} sur {$totalSteps}). Veuillez en prendre connaissance et donner votre avis.",
                    $texteType,
                    $texteId
                );
            }
        }
    }

    /**
     * À l'initiation d'un texte, notifie (à titre informatif, pas "action requise")
     * toutes les institutions qui interviendront plus tard dans le circuit — au-delà
     * de la 1ère étape (l'initiateur, déjà au courant) et de la 2e (déjà notifiée
     * "action requise" par notifyCircuitProgress). Une seule notification par
     * institution même si elle intervient à plusieurs étapes du même circuit.
     */
    protected function notifyUpcomingCircuitParticipants(
        int $circuitId,
        string $texteType,
        int $texteId,
        string $textLabel,
        int $initiatorInstitutionId,
        int $alreadyNotifiedInstitutionId
    ): void {
        $steps = EtapeCircuit::query()
            ->where('circuit_id', $circuitId)
            ->orderBy('ordre')
            ->get(['id', 'ordre', 'nom', 'institution_id', 'institution_source']);

        if ($steps->count() <= 2) {
            return;
        }

        $seen = array_filter([$initiatorInstitutionId, $alreadyNotifiedInstitutionId]);

        foreach ($steps->slice(2) as $step) {
            $institutionId = $this->resolveStepInstitutionId($step, $texteType, $texteId);
            if (! $institutionId || in_array($institutionId, $seen, true)) {
                continue;
            }
            $seen[] = $institutionId;

            $this->notifyInstitutionUsers(
                $institutionId,
                'Un texte a été initié',
                "Le {$texteType} « {$textLabel} » vient d'être initié. Vous serez amené(e) à intervenir sur ce dossier à l'étape « {$step->nom} ».",
                $texteType,
                $texteId
            );
        }
    }

    /**
     * Notifie tous les super-admins (ex: quand une décision finale d'adoption
     * est requise sur un texte ayant franchi toutes les étapes du circuit).
     */
    protected function notifySuperAdmins(string $title, string $message, string $texteType, int $texteId): void
    {
        $userIds = User::query()->where('is_supra_admin', true)->pluck('id');

        foreach ($userIds as $userId) {
            Notification::create([
                'user_id'   => (int) $userId,
                'text_type' => $texteType,
                'text_id'   => $texteId,
                'title'     => $title,
                'message'   => $message,
                'is_read'   => false,
            ]);
        }
    }

    /**
     * Enregistre les documents obligatoires fournis à l'initiation d'un texte
     * (document principal, exposé des motifs, fiche circulaire), tous rattachés
     * à l'étape d'initiation ($stepId). Les champs manquants sont ignorés : la
     * présence obligatoire de ces fichiers est garantie en amont par la validation
     * du FormRequest (LoiRequest/DecretRequest/OrdonnanceRequest) sur la création.
     */
    protected function attachInitiationDocuments(Request $request, string $textTypeClass, int $textId, ?int $stepId): void
    {
        $filesByCategorie = [
            'document'         => null,
            'expose_motifs'    => 'expose_motifs',
            'fiche_circulaire' => 'fiche_circulaire',
        ];

        foreach ($filesByCategorie as $inputName => $categorie) {
            if (! $request->hasFile($inputName)) {
                continue;
            }

            $file = $request->file($inputName);
            $stored = $file->store('documents', 'public');
            if (! $stored) {
                continue;
            }

            Document::create([
                'text_type'    => $textTypeClass,
                'text_id'      => $textId,
                'text_step_id' => $stepId,
                'categorie'    => $categorie,
                'name'         => $file->getClientOriginalName(),
                'file_path'    => $stored,
                'file_type'    => $file->getClientMimeType(),
                'is_signed'    => false,
                'uploaded_by'  => auth()->id(),
            ]);
        }
    }

    /**
     * Crée une notification pour chaque utilisateur d'une institution.
     */
    protected function notifyInstitutionUsers(
        int $institutionId,
        string $title,
        string $message,
        string $texteType,
        int $texteId
    ): void {
        $userIds = User::query()
            ->where('institution_id', $institutionId)
            ->pluck('id')
            ->merge(
                RoleUserInstitution::query()
                    ->where('institution_id', $institutionId)
                    ->pluck('user_id')
            )
            ->unique()
            ->filter();

        foreach ($userIds as $userId) {
            Notification::create([
                'user_id'   => (int) $userId,
                'text_type' => $texteType,
                'text_id'   => $texteId,
                'title'     => $title,
                'message'   => $message,
                'is_read'   => false,
            ]);
        }
    }
}
