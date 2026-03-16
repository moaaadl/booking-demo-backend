<?php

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
