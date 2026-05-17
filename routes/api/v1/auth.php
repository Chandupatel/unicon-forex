<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Auth Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/auth  (set in routes/api.php)
|
| Public   — no Bearer token required
| Protected — auth:sanctum middleware (Bearer token in Authorization header)
|
*/

// ── Public ────────────────────────────────────────────────────────────────────
Route::post('register', [AuthController::class, 'register'])->name('api.v1.auth.register');
Route::post('signup',   [AuthController::class, 'register'])->name('api.v1.auth.signup');   // alias
Route::post('login',    [AuthController::class, 'login'])->name('api.v1.auth.login');

// ── Protected ─────────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    Route::get('profile',         [AuthController::class, 'profile'])->name('api.v1.auth.profile');
    Route::post('update-profile', [AuthController::class, 'updateProfile'])->name('api.v1.auth.update-profile');
    Route::post('change-password',[AuthController::class, 'changePassword'])->name('api.v1.auth.change-password');
    Route::post('logout',         [AuthController::class, 'logout'])->name('api.v1.auth.logout');
});
