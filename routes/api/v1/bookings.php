<?php

use App\Http\Controllers\Api\V1\Bookings\BookingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Bookings Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/bookings  (set in routes/api.php)
| All routes require a valid Sanctum Bearer token.
|
| clientNumber is always derived from the authenticated user's sun_lync_user_id.
|
| POST /create-booking         — book a tanning session (check membership → insert transaction)
| GET  /get-bookings           — available packages for the client
| GET  /get-my-bookings        — tanning session history (tranType=T)
| GET  /get-tran-history       — full transaction history (T,R,P,M)
| GET  /get-membership-status  — current membership records
|
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/create-booking',        [BookingController::class, 'createBooking'])     ->name('api.v1.bookings.create-booking');
    Route::get('/get-bookings',           [BookingController::class, 'getBookings'])       ->name('api.v1.bookings.get-bookings');
    Route::get('/get-my-bookings',        [BookingController::class, 'getMyBookings'])     ->name('api.v1.bookings.get-my-bookings');
    Route::get('/get-tran-history',       [BookingController::class, 'getTranHistory'])    ->name('api.v1.bookings.get-tran-history');
    Route::get('/get-membership-status',  [BookingController::class, 'getMembershipStatus'])->name('api.v1.bookings.get-membership-status');
});
