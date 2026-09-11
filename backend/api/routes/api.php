<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CircuitController;
use App\Http\Controllers\Api\DecretController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EtapeCircuitController;
use App\Http\Controllers\Api\HistoriqueEtapeTexteController;
use App\Http\Controllers\Api\InstitutionController;
use App\Http\Controllers\Api\InterventionController;
use App\Http\Controllers\Api\LoiController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrdonnanceController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;

// Routes publiques (sans authentification)
Route::post('login', [AuthController::class, 'login']);
// Liste publique des institutions
Route::get('institutions', [\App\Http\Controllers\Api\InstitutionController::class, 'index']);

// Tableau de suivi public : agrège lois + décrets + ordonnances sans authentification
Route::get('textes-publics', function () {
    $lois = \App\Models\Loi::select('id','titre','numero_loi as reference','etat','institution_id','circuit_id','created_at')
        ->orderBy('created_at','desc')->get()
        ->map(fn($t) => array_merge($t->toArray(), ['_type' => 'Loi', '_titre' => $t->titre]));

    $decrets = \App\Models\Decret::select('id','objet as titre','numero_decret as reference','etat','institution_id','circuit_id','created_at')
        ->orderBy('created_at','desc')->get()
        ->map(fn($t) => array_merge($t->toArray(), ['_type' => 'Arrêté', '_titre' => $t->titre ?? $t->objet]));

    $ordonnances = \App\Models\Ordonnance::select('id','objet as titre','numero_ordonnance as reference','etat','institution_id','circuit_id','created_at')
        ->orderBy('created_at','desc')->get()
        ->map(fn($t) => array_merge($t->toArray(), ['_type' => 'Ordonnance', '_titre' => $t->titre ?? $t->objet]));

    $institutionMap = \App\Models\Institution::pluck('nom','id');
    $etapesMap = \App\Models\EtapeCircuit::all()->groupBy('circuit_id');
    $usersByInstitution = \App\Models\User::query()
        ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
        ->select('users.id', 'users.nom', 'users.prenom', 'users.institution_id', 'roles.nom as role_nom')
        ->whereNotNull('users.institution_id')
        ->orderBy('users.id')
        ->get()
        ->groupBy('institution_id');

    $all = $lois->concat($decrets)->concat($ordonnances)->sortByDesc('created_at')->values()
        ->map(function ($t) use ($institutionMap, $etapesMap, $usersByInstitution) {
            $completedCount = \App\Models\HistoriqueEtapeTexte::where('texte_type', match($t['_type']) {
                'Loi' => 'loi', 'Arrêté' => 'decret', default => 'ordonnance',
            })
                ->where('texte_id', $t['id'])
                ->where('statut', 'valide')
                ->whereNotNull('etape_circuit_id')
                ->distinct('etape_circuit_id')
                ->count('etape_circuit_id');

            $steps     = isset($t['circuit_id']) ? ($etapesMap[$t['circuit_id']] ?? collect()) : collect();
            $sortedSteps = $steps->sortBy('ordre')->values();
            $activeIndex = min($completedCount, max($sortedSteps->count()-1, 0));
            $activeStep= $sortedSteps->get($activeIndex);
            $totalSteps= $steps->count();
            $activeInstitutionId = $activeStep?->institution_id ? (int) $activeStep->institution_id : ($t['institution_id'] ? (int) $t['institution_id'] : null);
            $activeInstitutionName = $institutionMap[$activeInstitutionId] ?? ($institutionMap[$t['institution_id']] ?? '─');
            $activeStepName = $activeStep?->nom ?? '─';

            // Délai de 2 jours par étape
            $lastHistorique = \App\Models\HistoriqueEtapeTexte::where('texte_type', match($t['_type']) {
                'Loi' => 'loi', 'Arrêté' => 'decret', default => 'ordonnance',
            })->where('texte_id', $t['id'])->latest()->first();

            $stepStartedAt = $lastHistorique?->created_at ?? \Carbon\Carbon::parse($t['created_at']);
            $deadlineAt = $stepStartedAt->copy()->addDays(2);
            $remainingHours = (int) now()->diffInHours($deadlineAt, false);
            $delaiJours = max(0, (int) ceil($remainingHours / 24));
            $delaiLabel = $remainingHours <= 0
                ? 'Dépassement'
                : ($remainingHours <= 24 ? 'Échéance proche' : 'Dans les délais');

            $institutionUsers = collect($usersByInstitution[$activeInstitutionId] ?? []);
            $normalizedStep = \Illuminate\Support\Str::lower((string) $activeStepName);
            $isPreparationStep = $activeIndex === 0
                || \Illuminate\Support\Str::contains($normalizedStep, ['preparation', 'initiation']);

            // Nombre de jours de retard sur l'étape active (délai de 2 jours par étape).
            // Pas de retard applicable sur l'étape d'initiation : l'institution qui
            // rédige le texte n'est pas "en attente" d'une autre institution.
            $retardJours = (! $isPreparationStep && $remainingHours < 0)
                ? (int) ceil(abs($remainingHours) / 24)
                : 0;

            $targetRoleKeywords = $isPreparationStep
                ? ['initiat', 'redact']
                : ['validat', 'signat', 'approbat', 'visa'];

            $selectedUser = $institutionUsers->first(function ($u) use ($targetRoleKeywords) {
                $roleName = \Illuminate\Support\Str::lower((string) ($u->role_nom ?? ''));
                foreach ($targetRoleKeywords as $keyword) {
                    if (\Illuminate\Support\Str::contains($roleName, $keyword)) {
                        return true;
                    }
                }

                return false;
            }) ?? $institutionUsers->first();

            $agentMask = 'Non affecté';
            $roleLabel = $isPreparationStep ? 'Initiateur' : 'Validateur';

            if ($selectedUser) {
                $initialPrenom = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($selectedUser->prenom ?? ''), 0, 1));
                $initialNom = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($selectedUser->nom ?? ''), 0, 1));
                $agentMask = trim(($initialPrenom ?: 'A').'. '.($initialNom ?: 'X').'.');
                $roleLabel = (string) ($selectedUser->role_nom ?: $roleLabel);
            }

            return [
                'id'          => $t['id'],
                '_type'       => $t['_type'],
                'titre'       => $t['_titre'] ?? '─',
                'reference'   => $t['reference'] ?? '─',
                'etat'        => $t['etat'] ?? 'en_cours',
                'etape'       => $activeStepName,
                'etape_position' => $totalSteps > 0 ? (($activeIndex + 1).' / '.$totalSteps) : '─',
                'institution' => $institutionMap[$t['institution_id']] ?? '─',
                'institution_responsable' => $activeInstitutionName,
                'role_responsable' => $roleLabel,
                'agent_responsable' => $agentMask,
                'delais_jours'=> $delaiJours,
                'delais_heures_restantes' => $remainingHours,
                'delais_libelle' => $delaiLabel,
                'retard_jours' => $retardJours,
                'progression' => $totalSteps > 0 ? round(($completedCount / $totalSteps) * 100) : 0,
                'created_at'  => $t['created_at'],
            ];
        });

    return response()->json(['data' => $all]);
});

// Routes protégées (authentification Sanctum requise)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    Route::post('lois/{id}/retour', [LoiController::class, 'retour']);
    Route::post('lois/{id}/corriger-renvoyer', [LoiController::class, 'corrigerRenvoyer']);
    Route::post('lois/{id}/valider', [LoiController::class, 'valider']);
    Route::post('lois/{id}/publier', [LoiController::class, 'publier']);
    Route::post('lois/{id}/marquer-non-adopte', [LoiController::class, 'marquerNonAdopte']);
    Route::post('decrets/{id}/retour', [DecretController::class, 'retour']);
    Route::post('decrets/{id}/corriger-renvoyer', [DecretController::class, 'corrigerRenvoyer']);
    Route::post('decrets/{id}/valider', [DecretController::class, 'valider']);
    Route::post('decrets/{id}/publier', [DecretController::class, 'publier']);
    Route::post('decrets/{id}/marquer-non-adopte', [DecretController::class, 'marquerNonAdopte']);
    Route::post('ordonnances/{id}/retour', [OrdonnanceController::class, 'retour']);
    Route::post('ordonnances/{id}/corriger-renvoyer', [OrdonnanceController::class, 'corrigerRenvoyer']);
    Route::post('ordonnances/{id}/valider', [OrdonnanceController::class, 'valider']);
    Route::post('ordonnances/{id}/publier', [OrdonnanceController::class, 'publier']);
    Route::post('ordonnances/{id}/marquer-non-adopte', [OrdonnanceController::class, 'marquerNonAdopte']);

    Route::apiResource('circuits', CircuitController::class);
    Route::apiResource('decrets', DecretController::class);
    Route::get('documents/{id}/download', [DocumentController::class, 'download']);
    Route::apiResource('documents', DocumentController::class);
    Route::apiResource('etapes-circuits', EtapeCircuitController::class);
    Route::apiResource('historiques', HistoriqueEtapeTexteController::class);
    Route::apiResource('institutions', InstitutionController::class)->except(['index']);
    // Supra-admin management (promotion/démotion, assignation de rôles)
    Route::post('institutions/{institution}/promote-supra-admin', [\App\Http\Controllers\Api\SupraAdminController::class, 'promote']);
    Route::post('institutions/{institution}/demote-supra-admin', [\App\Http\Controllers\Api\SupraAdminController::class, 'demote']);
    Route::post('institutions/{institution}/assign-role', [\App\Http\Controllers\Api\SupraAdminController::class, 'assignRole']);
    Route::post('institutions/{institution}/revoke-role', [\App\Http\Controllers\Api\SupraAdminController::class, 'revokeRole']);
    Route::apiResource('interventions', InterventionController::class);
    Route::post('lois', [LoiController::class, 'store'])->middleware('not-observateur');
    Route::post('decrets', [DecretController::class, 'store'])->middleware('not-observateur');
    Route::post('ordonnances', [OrdonnanceController::class, 'store'])->middleware('not-observateur');
    Route::apiResource('lois', LoiController::class)->except(['store']);
    Route::apiResource('decrets', DecretController::class)->except(['store']);
    Route::apiResource('ordonnances', OrdonnanceController::class)->except(['store']);
    Route::post('notifications/mark-all-read', [\App\Http\Controllers\Api\NotificationController::class, 'markAllRead']);
    Route::apiResource('notifications', NotificationController::class);
    Route::apiResource('ordonnances', OrdonnanceController::class);
    Route::apiResource('roles', RoleController::class);
    Route::get('users/activity', [UserController::class, 'activity']);
    Route::apiResource('users', UserController::class);
});
