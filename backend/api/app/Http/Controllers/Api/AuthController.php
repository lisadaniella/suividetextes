<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    private function authUserPayload(User $user): array
    {
        $user->loadMissing('role:id,nom', 'institution:id,nom');

        return [
            'id' => $user->id,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'email' => $user->email,
            'institution_id' => $user->institution_id,
            'institution_nom' => $user->institution?->nom,
            'role_id' => $user->role_id,
            'role_nom' => $user->role?->nom,
            'is_supra_admin' => $this->isSuperAdminUser($user),
            'is_entity_admin' => $this->isEntityAdminUser($user),
        ];
    }

    /**
     * Login utilisateur et générer API token Sanctum
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants fournis sont incorrects.'],
            ]);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $token = $user->createToken('api-token', ['*'], now()->addDays(365))->plainTextToken;

        return $this->successResponse([
            'user' => $this->authUserPayload($user),
            'token' => $token
        ], 200);
    }

    /**
     * Logout utilisateur et révoquer token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        // Révoquer tous les tokens de l'utilisateur authentifié
        $request->user()->tokens()->delete();

        return $this->successResponse([
            'message' => 'Déconnexion réussie'
        ], 200);
    }

    /**
     * Récupérer l'utilisateur authentifié
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $this->errorResponse('Session invalide.', 401);
        }

        return $this->successResponse($this->authUserPayload($user), 200);
    }
}
