<?php

use App\Http\Controllers\Api\V1\Memberships\MembershipController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V1 — Memberships Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/memberships  (set in routes/api.php)
| All routes require a valid Sanctum Bearer token.
|
| Reference data (lookup before purchasing):
|   GET  /plans/eft            — EFT membership plan catalogue
|   GET  /plans/noneft         — Non-EFT membership plan catalogue
|   GET  /eft-deduct-types     — EFT payment type options (VISA, MC, …)
|   GET  /eft-draw-days        — Permitted monthly EFT draw days
|
| Client membership management:
|   GET  /client               — authenticated user's membership records
|   POST /insert               — assign a new membership plan
|   POST /cancel               — cancel an active membership
|   POST /activate             — reactivate a cancelled/inactive membership
|   POST /upgrade              — upgrade to a higher-tier plan
|   POST /downgrade            — downgrade to a lower-tier plan
|   POST /unfreeze             — unfreeze a paused membership
|
| Legacy (deprecated — use /client for new code):
|   GET  /legacy/{clientnumber}
|
*/

Route::middleware('auth:sanctum')->group(function () {

    // ── Reference / lookup data ───────────────────────────────────────────────
    Route::get('/plans/eft',        [MembershipController::class, 'eftPlans'])       ->name('api.v1.memberships.plans.eft');
    Route::get('/plans/noneft',     [MembershipController::class, 'nonEftPlans'])    ->name('api.v1.memberships.plans.noneft');
    Route::get('/eft-deduct-types', [MembershipController::class, 'eftDeductTypes'])->name('api.v1.memberships.eft-deduct-types');
    Route::get('/eft-draw-days',    [MembershipController::class, 'eftDrawDays'])   ->name('api.v1.memberships.eft-draw-days');

    // ── Client membership records ─────────────────────────────────────────────
    Route::get('/client', [MembershipController::class, 'clientMemberships'])->name('api.v1.memberships.client');

    // ── Membership lifecycle operations ───────────────────────────────────────
    Route::post('/insert',    [MembershipController::class, 'insert'])   ->name('api.v1.memberships.insert');
    Route::post('/cancel',    [MembershipController::class, 'cancel'])   ->name('api.v1.memberships.cancel');
    Route::post('/activate',  [MembershipController::class, 'activate']) ->name('api.v1.memberships.activate');
    Route::post('/upgrade',   [MembershipController::class, 'upgrade'])  ->name('api.v1.memberships.upgrade');
    Route::post('/downgrade', [MembershipController::class, 'downgrade'])->name('api.v1.memberships.downgrade');
    Route::post('/unfreeze',  [MembershipController::class, 'unfreeze']) ->name('api.v1.memberships.unfreeze');

    // ── Legacy (deprecated) ───────────────────────────────────────────────────
    Route::get('/legacy/{clientnumber}', [MembershipController::class, 'legacyInfo'])->name('api.v1.memberships.legacy');
});
