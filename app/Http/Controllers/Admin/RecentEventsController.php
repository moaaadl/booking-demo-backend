<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminBroadcastService;
use Illuminate\Http\JsonResponse;

/**
 * Contrôleur pour les événements + espaces récents du dashboard admin.
 *
 * Delegates to AdminBroadcastService::buildRecentItems() to ensure
 * the HTTP initial load and the WebSocket broadcasts return the same shape.
 */
class RecentEventsController extends Controller
{
    /**
     * Retourne les 8 items récents (événements + espaces mélangés).
     */
    public function index(): JsonResponse
    {
        $items = AdminBroadcastService::buildRecentItems();

        return response()->json([
            'success' => true,
            'data'    => $items,
            'message' => 'Items récents récupérés avec succès',
        ], 200);
    }
}
