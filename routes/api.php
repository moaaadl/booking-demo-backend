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
use App\Http\Controllers\Api\OrganizerDashboardController;
use App\Http\Controllers\Api\OrganizerEventController;
use App\Http\Controllers\Api\OrganizerProfileController;
use App\Http\Controllers\Api\OrganizerSpaceController;
use App\Http\Controllers\Api\PaymentController;

Route::post("/forgot-password", [
    PasswordResetController::class,
    "sendResetLinkEmail",
])->name("password.email");
Route::post("/reset-password", [PasswordResetController::class, "reset"])->name(
    "password.store",
);

Route::get("/auth/google/redirect", [GoogleAuthController::class, "redirect"]);
Route::get("/auth/google/callback", [GoogleAuthController::class, "callback"]);
Route::post("/auth/google/verify", [GoogleAuthController::class, "verify"]);

Route::get("/user", function (Request $request) {
    return $request->user();
})->middleware("auth:sanctum");

Route::get("/events", [EvenementController::class, "index"]);
Route::get("/events/{id}", [EvenementController::class, "show"]);
Route::get("/events/{id}/reviews", [\App\Http\Controllers\Api\ReviewController::class, "index"]);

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

// Stripe webhook — must be outside auth, uses raw signature verification
Route::post('/payment/webhook', [PaymentController::class, 'webhook']);

Route::middleware("auth:sanctum")->group(function () {
    Route::post("/logout", [AuthController::class, "logout"]);
    Route::get("/profile", [ProfileController::class, "show"]);
    Route::post("/profile", [ProfileController::class, "update"]);
    Route::post("/change-password", [ProfileController::class, "changePassword"]);
    Route::put("/profile/notifications", [ProfileController::class, "updateNotifications"]);
    Route::delete("/user", [ProfileController::class, "destroy"]);

    Route::get("/user/reservations", [UserReservationController::class, "index"]);
    Route::get("/user/next-event", [UserReservationController::class, "nextEvent"]);
    Route::get("/user/notifications", [App\Http\Controllers\Api\UserNotificationController::class, "index"]);
    Route::get("/user/notifications/unread-count", [App\Http\Controllers\Api\UserNotificationController::class, "unreadCount"]);
    Route::patch("/user/notifications/{id}/read", [App\Http\Controllers\Api\UserNotificationController::class, "markRead"]);
    Route::patch("/user/notifications/read-all", [App\Http\Controllers\Api\UserNotificationController::class, "markAllRead"]);
    
    Route::post("/events/{id}/reviews", [\App\Http\Controllers\Api\ReviewController::class, "store"]);
    Route::get("/events/{id}/reviews/can-review", [\App\Http\Controllers\Api\ReviewController::class, "canReview"]);
    Route::post("/reservations", [ReservationController::class, "store"]);
    Route::get("/reservations/{id}/ticket/download", [ReservationController::class, "download"]);
    Route::post("/space-reservations", [ReservationEspaceController::class, "store"]);
    Route::post("/space-reservations/{id}/checkout", [ReservationEspaceController::class, "checkout"]);

    // Stripe Payment
    Route::post('/payment/intent', [PaymentController::class, 'createIntent']);
    Route::post('/payment/stripe/confirm', [PaymentController::class, 'confirmStripe']);

    // PayPal Payment
    Route::post('/payment/paypal/create', [PaymentController::class, 'createPaypalOrder']);
    Route::post('/payment/paypal/capture', [PaymentController::class, 'capturePaypalOrder']);

    // --- ORGANIZER PORTAL ROUTES ---
    Route::middleware('role:organisateur')->prefix('organizer')->group(function () {
        Route::get('/profile', [OrganizerProfileController::class, 'show']);
        Route::put('/profile', [OrganizerProfileController::class, 'update']);
        Route::put('/password', [OrganizerProfileController::class, 'updatePassword']);
        Route::get('/dashboard', [OrganizerDashboardController::class, 'index']);
        Route::get('/recent-events', [OrganizerDashboardController::class, 'recentEvents']);
        Route::get('/activity-feed', [OrganizerDashboardController::class, 'activityFeed']);
        Route::get('/events', [OrganizerEventController::class, 'index']);
        Route::post('/events', [OrganizerEventController::class, 'store']);
        Route::post('/events/upload-image', [OrganizerEventController::class, 'uploadImage']);
        Route::put('/events/{id}', [OrganizerEventController::class, 'update']);
        Route::delete('/events/{id}', [OrganizerEventController::class, 'destroy']);
        Route::put('/events/{id}/archive', [OrganizerEventController::class, 'archive']);
        Route::get('/payments', [App\Http\Controllers\Api\OrganizerPaymentController::class, 'index']);
        Route::get('/check-in/events', [App\Http\Controllers\Api\OrganizerCheckInController::class, 'events']);
        Route::get('/check-in/stats', [App\Http\Controllers\Api\OrganizerCheckInController::class, 'stats']);
        Route::post('/check-in/lookup', [App\Http\Controllers\Api\OrganizerCheckInController::class, 'lookup']);
        Route::post('/check-in', [App\Http\Controllers\Api\OrganizerCheckInController::class, 'checkIn']);
        Route::get('/notifications', [App\Http\Controllers\Api\OrganizerNotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [App\Http\Controllers\Api\OrganizerNotificationController::class, 'unreadCount']);
        Route::patch('/notifications/{id}/read', [App\Http\Controllers\Api\OrganizerNotificationController::class, 'markRead']);
        Route::patch('/notifications/read-all', [App\Http\Controllers\Api\OrganizerNotificationController::class, 'markAllRead']);
        Route::get('/participants/export', [App\Http\Controllers\Api\OrganizerParticipantController::class, 'export']);
        Route::get('/participants', [App\Http\Controllers\Api\OrganizerParticipantController::class, 'index']);
        
        // Spaces management
        Route::get('/spaces', [OrganizerSpaceController::class, 'index']);
        Route::post('/spaces', [OrganizerSpaceController::class, 'store']);
        Route::post('/spaces/upload-photo', [OrganizerSpaceController::class, 'uploadPhoto']);
        Route::put('/spaces/{id}', [OrganizerSpaceController::class, 'update']);
        Route::delete('/spaces/{id}', [OrganizerSpaceController::class, 'destroy']);
        Route::get('/spaces/{id}/amenities', [OrganizerSpaceController::class, 'getAmenities']);
        Route::post('/spaces/{id}/amenities', [OrganizerSpaceController::class, 'addAmenity']);
        Route::delete('/spaces/{id}/amenities/{amenityId}', [OrganizerSpaceController::class, 'removeAmenity']);
    });

    // --- ADMIN PORTAL ROUTES ---
    // Toutes les routes admin nécessitent auth:sanctum + role:admin
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        // Dashboard admin - statistiques générales
        Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index']);

        // Profile, Password & Logs Admin
        Route::get('/profile', [App\Http\Controllers\Admin\AdminProfileController::class, 'show']);
        Route::put('/profile', [App\Http\Controllers\Admin\AdminProfileController::class, 'update']);
        Route::put('/password', [App\Http\Controllers\Admin\AdminProfileController::class, 'updatePassword']);
        Route::get('/logs/export', [App\Http\Controllers\Admin\AdminProfileController::class, 'exportLogs']);

        // Graphique des réservations - données agrégées par semaine ou par mois
        Route::get('/reservations-chart', [App\Http\Controllers\Admin\ReservationChartController::class, 'index']);
        
        // Dashboard admin - événements récents et feed d'activité
        Route::get('/recent-events', [App\Http\Controllers\Admin\RecentEventsController::class, 'index']);
        Route::get('/activity-feed', [App\Http\Controllers\Admin\ActivityFeedController::class, 'index']);
        
        // Gestion des événements
        Route::get('/events', [App\Http\Controllers\Admin\AdminEventController::class, 'index']);
        Route::get('/events/{id}', [App\Http\Controllers\Admin\AdminEventController::class, 'show']);
        Route::patch('/events/{id}/status', [App\Http\Controllers\Admin\AdminEventController::class, 'updateStatus']);
        Route::delete('/events/{id}', [App\Http\Controllers\Admin\AdminEventController::class, 'destroy']);
        
        // Gestion des utilisateurs
        Route::get('/users', [App\Http\Controllers\Admin\AdminUserController::class, 'index']);
        Route::get('/users/{id}', [App\Http\Controllers\Admin\AdminUserController::class, 'show']);
        Route::patch('/users/{id}/role', [App\Http\Controllers\Admin\AdminUserController::class, 'updateRole']);
        Route::delete('/users/{id}', [App\Http\Controllers\Admin\AdminUserController::class, 'destroy']);
        
        // Gestion des réservations
        Route::get('/reservations', [App\Http\Controllers\Admin\AdminReservationController::class, 'index']);
        Route::get('/reservations/export', [App\Http\Controllers\Admin\AdminReservationController::class, 'exportCsv']);
        Route::get('/reservations/events-list', [App\Http\Controllers\Admin\AdminReservationController::class, 'eventsList']);
        Route::get('/reservations/tickets/{id}', [App\Http\Controllers\Admin\AdminReservationController::class, 'showTicketReservation']);
        Route::get('/reservations/spaces/{id}', [App\Http\Controllers\Admin\AdminReservationController::class, 'showSpaceReservation']);
        Route::patch('/reservations/tickets/{id}/status', [App\Http\Controllers\Admin\AdminReservationController::class, 'updateTicketStatus']);
    });
});
