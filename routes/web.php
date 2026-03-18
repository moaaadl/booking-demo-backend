<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'Eventify API is running']);
});

Route::get('/login', function () {
    return response()->json([
        'message' => 'Veuillez vous authentifier via l\'API /api/login.',
    ], 401);
})->name('login');
