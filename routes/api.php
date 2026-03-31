<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EvenementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PasswordResetController;
use \App\Http\Controllers\Api\ReservationController;
use \App\Http\Controllers\Api\SpaceController;
use \App\Http\Controllers\Api\ReservationEspaceController;
use \App\Http\Controllers\Api\UserReservationController;

Route::post("/forgot-password", [
    PasswordResetController::class,
    "sendResetLinkEmail",
])->name("password.email");
Route::post("/reset-password", [PasswordResetController::class, "reset"])->name(
    "password.store",
);

Route::get("/auth/google/redirect", [GoogleAuthController::class, "redirect"]);
Route::get("/auth/google/callback", [GoogleAuthController::class, "callback"]);

Route::get("/user", function (Request $request) {
    return $request->user();
})->middleware("auth:sanctum");

Route::get("/events", [EvenementController::class, "index"]);
Route::get("/events/{id}", [EvenementController::class, "show"]);

Route::get("/spaces", [SpaceController::class, "index"]);
Route::get("/spaces/{id}", [SpaceController::class, "show"]);
Route::get("/spaces/{id}/booked-dates", [SpaceController::class, "bookedDates"]);

Route::get("/version", function () {
    return response()->json([
        "laravel" => app()->version(),
    ]);
});

Route::get("/home", function () {
    return response()->json([
        "Chef Project" => "Moaad",
    ]);
});

Route::post("/register", [AuthController::class, "register"]);
Route::post("/login", [AuthController::class, "login"]);

Route::middleware("auth:sanctum")->group(function () {
    Route::post("/logout", [AuthController::class, "logout"]);
    Route::get("/profile", [ProfileController::class, "show"]);
    Route::post("/profile", [ProfileController::class, "update"]);
    Route::post("/change-password", [ProfileController::class, "changePassword"]);
    Route::put("/profile/notifications", [ProfileController::class, "updateNotifications"]);
    Route::delete("/user", [ProfileController::class, "destroy"]);

    Route::get("/user/reservations", [UserReservationController::class, "index"]);
    Route::post("/reservations", [ReservationController::class, "store"]);
    Route::get("/reservations/{id}/ticket/download", [ReservationController::class, "download"]);
    Route::post("/space-reservations", [ReservationEspaceController::class, "store"]);
    Route::post("/space-reservations/{id}/checkout", [ReservationEspaceController::class, "checkout"]);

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
