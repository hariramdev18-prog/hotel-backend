<?php

use App\Http\Controllers\Api\Admin\AdminBookingController;
use App\Http\Controllers\Api\Admin\AdminRoomController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\GuestController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\RoomTypeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware(['jwt.auth'])->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);

    // Room Type routes
    Route::get('/room-types', [RoomTypeController::class, 'index']);

    // Room routes
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::get('/rooms/{id}', [RoomController::class, 'show']);

    // Booking routes
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'create']);
    Route::get('/bookings/stats', [BookingController::class, 'stats']);
    Route::get('/bookings/available-rooms', [BookingController::class, 'availableRooms']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    Route::post('/bookings/{id}/check-in', [BookingController::class, 'checkIn']);
    Route::post('/bookings/{id}/check-out', [BookingController::class, 'checkOut']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

    // Guest routes
    Route::get('/guests', [GuestController::class, 'index']);
    Route::post('/guests', [GuestController::class, 'create']);
    Route::get('/guests/search', [GuestController::class, 'search']);
    Route::get('/guests/stats', [GuestController::class, 'stats']);
    Route::get('/guests/{id}', [GuestController::class, 'show']);
    Route::put('/guests/{id}', [GuestController::class, 'update']);
    Route::delete('/guests/{id}', [GuestController::class, 'destroy']);
    Route::get('/guests/{id}/bookings', [GuestController::class, 'bookings']);

    // Payment routes
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'create']);
    Route::get('/payments/stats', [PaymentController::class, 'stats']);
    Route::get('/payments/pending-bookings', [PaymentController::class, 'getPendingBookings']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    Route::put('/payments/{id}', [PaymentController::class, 'update']);
    Route::delete('/payments/{id}', [PaymentController::class, 'destroy']);
    Route::get('/payments/booking/{bookingId}', [PaymentController::class, 'getByBooking']);
    Route::post('/payments/{id}/refund', [PaymentController::class, 'refund']);
    Route::get('/payments/{id}/invoice', [PaymentController::class, 'downloadInvoice']);
    Route::get('/payment-methods', [PaymentController::class, 'getPaymentMethods']);

    // Admin routes
    Route::middleware(['admin'])->prefix('admin')->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Admin Bookings
        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::post('/bookings/{id}/status', [AdminBookingController::class, 'updateStatus']);

        // Admin Rooms
        Route::get('/rooms', [AdminRoomController::class, 'index']);
        Route::post('/rooms', [AdminRoomController::class, 'store']);
        Route::put('/rooms/{id}', [AdminRoomController::class, 'update']);
        Route::delete('/rooms/{id}', [AdminRoomController::class, 'destroy']);
    });
});