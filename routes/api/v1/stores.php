<?php

use App\Http\Controllers\Api\V1\Stores\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Stores Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/stores  (set in routes/api.php)
| All routes in this file require a valid Sanctum Bearer token.
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/', [StoreController::class, 'index'])->name('api.v1.stores.index');
});
