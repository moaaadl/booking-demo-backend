<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware pour vérifier le rôle de l'utilisateur authentifié.
 * 
 * Ce middleware vérifie que l'utilisateur a le rôle requis pour accéder à une route.
 * Utilisation : Route::middleware(['auth:sanctum', 'role:admin'])
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $role  Le rôle requis (ex: 'admin', 'organisateur', 'client')
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Vérifier si l'utilisateur est authentifié
        if (!$request->user()) {
            return response()->json([
                'message' => 'Unauthenticated',
                'code' => 401
            ], 401);
        }

        // Vérifier si l'utilisateur a le rôle requis
        if ($request->user()->role !== $role) {
            return response()->json([
                'message' => 'Forbidden',
                'code' => 403
            ], 403);
        }

        return $next($request);
    }
}
