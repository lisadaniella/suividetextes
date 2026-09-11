<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureNotObservateur
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['error' => 'Authentification requise.'], 401);
        }

        if ($user->is_supra_admin) {
            return $next($request);
        }

        $user->loadMissing('role:id,nom');
        $roleName = mb_strtolower(trim((string) ($user->role?->nom ?? '')));

        if (str_contains($roleName, 'observateur')) {
            return response()->json([
                'error' => 'Rôle Observateur en lecture seule : création de texte interdite.',
            ], 403);
        }

        return $next($request);
    }
}
