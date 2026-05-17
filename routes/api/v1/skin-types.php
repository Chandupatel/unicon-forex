<?php

use App\Http\Controllers\Api\V1\SkinTypes\SkinTypeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Skin Types Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/skin-types  (set in routes/api.php)
| All routes in this file require a valid Sanctum Bearer token.
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/', [SkinTypeController::class, 'index'])->name('api.v1.skin-types.index');
});
