<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSuspended
{
    /**
     * Handle an incoming request to check if user is suspended.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->is_suspended) {
            // Facultatif: Révoquer le token s'ils sont trouvés comme suspendus
            $request->user()->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Your account has been suspended. Please contact support.',
                'code' => 403,
            ], 403);
        }

        return $next($request);
    }
}
