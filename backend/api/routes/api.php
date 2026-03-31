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
// Vérifier le matricule d'un ministère pour accéder à l'espace réservé
Route::post('institutions/verify-matricule', [\App\Http\Controllers\Api\InstitutionController::class, 'verifyMatricule']);
// Liste publique des institutions
Route::get('institutions', [\App\Http\Controllers\Api\InstitutionController::class, 'index']);

// Routes protégées (authentification Sanctum requise)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    Route::post('lois/{id}/retour', [LoiController::class, 'retour']);
    Route::post('lois/{id}/corriger-renvoyer', [LoiController::class, 'corrigerRenvoyer']);
    Route::post('lois/{id}/valider', [LoiController::class, 'valider']);
    Route::post('decrets/{id}/retour', [DecretController::class, 'retour']);
    Route::post('decrets/{id}/corriger-renvoyer', [DecretController::class, 'corrigerRenvoyer']);
    Route::post('decrets/{id}/valider', [DecretController::class, 'valider']);
    Route::post('ordonnances/{id}/retour', [OrdonnanceController::class, 'retour']);
    Route::post('ordonnances/{id}/corriger-renvoyer', [OrdonnanceController::class, 'corrigerRenvoyer']);
    Route::post('ordonnances/{id}/valider', [OrdonnanceController::class, 'valider']);

    Route::apiResource('circuits', CircuitController::class);
    Route::apiResource('decrets', DecretController::class);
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
    Route::apiResource('lois', LoiController::class);
    Route::apiResource('notifications', NotificationController::class);
    Route::apiResource('ordonnances', OrdonnanceController::class);
    Route::apiResource('roles', RoleController::class);
    Route::get('users/activity', [UserController::class, 'activity']);
    Route::apiResource('users', UserController::class);
});
