<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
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

        // Créer un token API Sanctum valide 365 jours
        $token = $user->createToken('api-token', ['*'], now()->addDays(365))->plainTextToken;

        return $this->successResponse([
            'user' => $user,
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
        return $this->successResponse($request->user(), 200);
    }
}
