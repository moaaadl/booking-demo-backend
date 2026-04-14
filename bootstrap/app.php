<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CheckSuspended;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            CheckSuspended::class,
        ]);

        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // ─── CORS Configuration ───────────────────────────────────────────────
        $middleware->statefulApi();

        // ─── Add custom CORS headers for all responses ────────────────────────
        $middleware->after(function ($request, $response) {
            // Get frontend URLs from env
            $frontendUrl = config('app.frontend_url') ?? 'https://eventefy-fr-git-dev-moaaadls-projects.vercel.app';
            $localFrontend = 'http://localhost:5173';

            // Set CORS headers
            $response->headers->set('Access-Control-Allow-Origin', $frontendUrl);
            $response->headers->set('Access-Control-Allow-Origin', $localFrontend);
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
            $response->headers->set('Access-Control-Max-Age', '86400');

            // Security headers
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('X-XSS-Protection', '1; mode=block');

            return $response;
        });

        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('api/*')) {
                return null;
            }

            return '/login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
