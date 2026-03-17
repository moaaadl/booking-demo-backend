<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/version', function () {
    return response()->json([
        'laravel' => app()->version(),
    ]);
});

Route::get('/home', function (){
    return response()->json([
        'Chef Project' => 'Moaad',
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // --- TEST ROUTES POUR POSTMAN ---
    
    // Route accessible uniquement par l'ADMIN
    // Route::get('/test/admin', function () {
    //     return response()->json(['message' => 'Succès! Vous êtes connecté en tant que super Admin.']);
    // })->middleware('role:admin');

    // // Route accessible uniquement par un ORGANISATEUR
    // Route::get('/test/organisateur', function () {
    //     return response()->json(['message' => 'Succès! Vous êtes connecté en tant qu\'Organisateur.']);
    // })->middleware('role:organisateur');

    // // Route accessible uniquement par un CLIENT
    // Route::get('/test/client', function () {
    //     return response()->json(['message' => 'Succès! Vous êtes connecté en tant que Client.']);
    // })->middleware('role:client');
});
