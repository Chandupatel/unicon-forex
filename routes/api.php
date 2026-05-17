<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes here are prefixed with /api and assigned the "api" middleware
| group (see Kernel.php). The existing /api/user endpoint is preserved.
|
| Versioned route files live under routes/api/{version}/.
| New modules: create routes/api/v1/{module}.php and load it below.
|
*/

// ── Legacy endpoint — kept as-is ─────────────────────────────────────────────
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ── V1 API ────────────────────────────────────────────────────────────────────
Route::prefix('v1')
    ->middleware('api.logger')
    ->group(function () {

        Route::prefix('auth')
            ->group(base_path('routes/api/v1/auth.php'));

        Route::prefix('skin-types')
            ->group(base_path('routes/api/v1/skin-types.php'));

        Route::prefix('stores')
            ->group(base_path('routes/api/v1/stores.php'));

        Route::prefix('memberships')
            ->group(base_path('routes/api/v1/memberships.php'));

        // Future modules:
        // Route::prefix('clients')->group(base_path('routes/api/v1/clients.php'));
        // Route::prefix('bookings')->group(base_path('routes/api/v1/bookings.php'));
        // Route::prefix('config')->group(base_path('routes/api/v1/config.php'));
    });
