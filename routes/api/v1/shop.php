<?php

use App\Http\Controllers\Api\V1\Shop\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Shop Routes  (SunLync V2 API)
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/shop  (set in routes/api.php)
| All routes require a valid Sanctum Bearer token.
|
| Global (no storecode):
|   GET /get-stores             — all store locations
|   GET /get-skin-types         — skin type list
|   GET /get-profile-questions  — health profile questionnaire
|   GET /get-packages           — available session packages
|
| Store-scoped (?storecode= required):
|   GET /get-employees          — staff list for a store
|   GET /get-products           — product catalogue for a store
|   GET /get-payment-types      — payment methods for a store
|   GET /get-payment-gateway    — SlimCD credentials (?storecode=&type=POS|Web)
|
*/

Route::middleware('auth:sanctum')->group(function () {

    // ── Global ────────────────────────────────────────────────────────────────
    Route::get('/get-stores',            [ShopController::class, 'getStores'])           ->name('api.v1.shop.get-stores');
    Route::get('/get-skin-types',        [ShopController::class, 'getSkinTypes'])        ->name('api.v1.shop.get-skin-types');
    Route::get('/get-profile-questions', [ShopController::class, 'getProfileQuestions']) ->name('api.v1.shop.get-profile-questions');
    Route::get('/get-packages',          [ShopController::class, 'getPackages'])         ->name('api.v1.shop.get-packages');

    // ── Store-scoped ──────────────────────────────────────────────────────────
    Route::get('/get-employees',         [ShopController::class, 'getEmployees'])        ->name('api.v1.shop.get-employees');
    Route::get('/get-products',          [ShopController::class, 'getProducts'])         ->name('api.v1.shop.get-products');
    Route::get('/get-payment-types',     [ShopController::class, 'getPaymentTypes'])     ->name('api.v1.shop.get-payment-types');
    Route::get('/get-payment-gateway',   [ShopController::class, 'getPaymentGateway'])   ->name('api.v1.shop.get-payment-gateway');
});
