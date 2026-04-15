<?php

use App\Http\Controllers\Admin\ActivityFeedController;
use App\Http\Controllers\Admin\AdminEventController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminReservationController;
use App\Http\Controllers\Admin\AdminSpaceController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RecentEventsController;
use App\Http\Controllers\Admin\ReservationChartController;
use App\Http\Controllers\Api\OrganizerCheckInController;
use App\Http\Controllers\Api\OrganizerDashboardController;
use App\Http\Controllers\Api\OrganizerEventController;
use App\Http\Controllers\Api\OrganizerNotificationController;
use App\Http\Controllers\Api\OrganizerParticipantController;
use App\Http\Controllers\Api\OrganizerPaymentController;
use App\Http\Controllers\Api\OrganizerProfileController;
use App\Http\Controllers\Api\OrganizerSpaceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReservationEspaceController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SpaceController;
use App\Http\Controllers\Api\UserNotificationController;
use App\Http\Controllers\Api\UserReservationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/forgot-password', [
    PasswordResetController::class,
    'sendResetLinkEmail',
])->name('password.email');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name(
    'password.store',
);

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::post('/auth/google/verify', [GoogleAuthController::class, 'verify']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/events', [EvenementController::class, 'index']);
Route::get('/events/{id}', [EvenementController::class, 'show']);
Route::get('/events/{id}/reviews', [ReviewController::class, 'index']);

Route::get('/spaces', [SpaceController::class, 'index']);
Route::get('/spaces/{id}', [SpaceController::class, 'show']);
Route::get('/spaces/{id}/booked-dates', [SpaceController::class, 'bookedDates']);

Route::get('/version', function () {
    return response()->json([
        'laravel' => app()->version(),
    ]);
});

Route::get('/home', function () {
    return response()->json([
        'Chef Project' => 'Moaad',
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Stripe webhook — must be outside auth, uses raw signature verification
Route::post('/payment/webhook', [PaymentController::class, 'webhook']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/change-password', [ProfileController::class, 'changePassword']);
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications']);
    Route::delete('/user', [ProfileController::class, 'destroy']);

    Route::get('/user/reservations', [UserReservationController::class, 'index']);
    Route::get('/user/next-event', [UserReservationController::class, 'nextEvent']);
    Route::get('/user/notifications', [UserNotificationController::class, 'index']);
    Route::get('/user/notifications/unread-count', [UserNotificationController::class, 'unreadCount']);
    Route::patch('/user/notifications/{id}/read', [UserNotificationController::class, 'markRead']);
    Route::patch('/user/notifications/read-all', [UserNotificationController::class, 'markAllRead']);

    Route::post('/events/{id}/reviews', [ReviewController::class, 'store']);
    Route::get('/events/{id}/reviews/can-review', [ReviewController::class, 'canReview']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::delete('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
    Route::get('/reservations/{id}/ticket/download', [ReservationController::class, 'download']);
    Route::post('/space-reservations', [ReservationEspaceController::class, 'store']);
    Route::post('/space-reservations/{id}/checkout', [ReservationEspaceController::class, 'checkout']);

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
        Route::get('/chart-data', [OrganizerDashboardController::class, 'chartData']);
        Route::get('/events', [OrganizerEventController::class, 'index']);
        Route::post('/events', [OrganizerEventController::class, 'store']);
        Route::post('/events/upload-image', [OrganizerEventController::class, 'uploadImage']);
        Route::put('/events/{id}', [OrganizerEventController::class, 'update']);
        Route::delete('/events/{id}', [OrganizerEventController::class, 'destroy']);
        Route::put('/events/{id}/archive', [OrganizerEventController::class, 'archive']);
        Route::get('/payments', [OrganizerPaymentController::class, 'index']);
        Route::get('/check-in/events', [OrganizerCheckInController::class, 'events']);
        Route::get('/check-in/stats', [OrganizerCheckInController::class, 'stats']);
        Route::post('/check-in/lookup', [OrganizerCheckInController::class, 'lookup']);
        Route::post('/check-in', [OrganizerCheckInController::class, 'checkIn']);
        Route::get('/notifications', [OrganizerNotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [OrganizerNotificationController::class, 'unreadCount']);
        Route::patch('/notifications/{id}/read', [OrganizerNotificationController::class, 'markRead']);
        Route::patch('/notifications/read-all', [OrganizerNotificationController::class, 'markAllRead']);
        Route::get('/participants/export', [OrganizerParticipantController::class, 'export']);
        Route::get('/participants', [OrganizerParticipantController::class, 'index']);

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
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Graphique des réservations - données agrégées par semaine ou par mois
        Route::get('/reservations-chart', [ReservationChartController::class, 'index']);

        // Dashboard admin - événements récents et feed d'activité
        Route::get('/recent-events', [RecentEventsController::class, 'index']);
        Route::get('/activity-feed', [ActivityFeedController::class, 'index']);

        Route::get('/events', [AdminEventController::class, 'index']);
        Route::get('/events/{id}', [AdminEventController::class, 'show']);
        Route::patch('/events/{id}/status', [AdminEventController::class, 'updateStatus']);
        Route::put('/events/{id}/approve', [AdminEventController::class, 'approve']);
        Route::put('/events/{id}/reject', [AdminEventController::class, 'reject']);
        Route::put('/events/{id}/flag', [AdminEventController::class, 'flag']);
        Route::delete('/events/{id}', [AdminEventController::class, 'destroy']);

        // Gestion des utilisateurs
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);
        Route::patch('/users/{id}/role', [AdminUserController::class, 'updateRole']);
        Route::put('/users/{id}/suspend', [AdminUserController::class, 'suspend']);
        Route::put('/users/{id}/unsuspend', [AdminUserController::class, 'unsuspend']);
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);

        // Gestion des réservations
        Route::get('/reservations/export', [AdminReservationController::class, 'export']);
        Route::get('/reservations', [AdminReservationController::class, 'index']);
        Route::get('/reservations/tickets/{id}', [AdminReservationController::class, 'showTicketReservation']);
        Route::get('/reservations/spaces/{id}', [AdminReservationController::class, 'showSpaceReservation']);
        Route::patch('/reservations/tickets/{id}/status', [AdminReservationController::class, 'updateTicketStatus']);

        // Gestion du Profil Admin
        Route::get('/profile', [AdminProfileController::class, 'getProfile']);
        Route::put('/profile', [AdminProfileController::class, 'updateProfile']);
        Route::post('/profile/avatar', [AdminProfileController::class, 'uploadAvatar']);
        Route::put('/password', [AdminProfileController::class, 'updatePassword']);
        Route::get('/logs/export', [AdminProfileController::class, 'exportLogs']);

        // Gestion des espaces
        Route::get('/spaces', [AdminSpaceController::class, 'index']);
        Route::patch('/spaces/{id}/status', [AdminSpaceController::class, 'updateStatus']);
        Route::delete('/spaces/{id}', [AdminSpaceController::class, 'destroy']);
    });
});
