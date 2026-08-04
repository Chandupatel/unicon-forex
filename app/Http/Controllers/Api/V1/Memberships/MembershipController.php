<?php

namespace App\Http\Controllers\Api\V1\Memberships;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Memberships\ActivateMembershipRequest;
use App\Http\Requests\Api\V1\Memberships\CancelMembershipRequest;
use App\Http\Requests\Api\V1\Memberships\DowngradeMembershipRequest;
use App\Http\Requests\Api\V1\Memberships\InsertMembershipRequest;
use App\Http\Requests\Api\V1\Memberships\UnfreezeMembershipRequest;
use App\Http\Requests\Api\V1\Memberships\UpgradeMembershipRequest;
use App\Services\SunLync\SunLyncMembershipService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * V1 Memberships controller.
 *
 * All endpoints require a valid Sanctum Bearer token (auth:sanctum).
 * Client-scoped operations use the authenticated user's sun_lync_user_id.
 *
 * Routes (prefix: /api/v1/memberships):
 *   GET  /client                — authenticated user's membership records
 *   GET  /plans/eft             — all EFT membership plan definitions
 *   GET  /plans/noneft          — all Non-EFT membership plan definitions
 *   GET  /eft-deduct-types      — EFT payment/deduction type options
 *   GET  /eft-draw-days         — permitted monthly EFT draw days
 *   POST /insert                — assign a new membership plan to the user
 *   POST /cancel                — cancel an active membership
 *   POST /activate              — reactivate a cancelled/inactive membership
 *   POST /upgrade               — upgrade to a higher-tier plan
 *   POST /downgrade             — downgrade to a lower-tier plan
 *   POST /unfreeze              — unfreeze a paused membership
 *   GET  /legacy/{clientnumber} — legacy CIP info (deprecated)
 */
class MembershipController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SunLyncMembershipService $membershipService) {}

    // =========================================================================
    // GET /api/v1/memberships/client
    // =========================================================================

    public function clientMemberships(Request $request): JsonResponse
    {
        $sunLyncId = $request->user()->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $response = $this->membershipService->getClientMemberships($sunLyncId);

        if ($response->failed()) {
            // SunLync returns 404 with "No Client memberships found" when the
            // client has no membership records — return empty list, not 502.
            if ($response->statusCode === 404) {
                return $this->successResponse([
                    'memberships' => [],
                    'total'       => 0,
                ], 'Memberships fetched successfully');
            }

            Log::error('SunLync getClientMemberships failed', [
                'user_id'   => $request->user()->id,
                'sun_lync'  => $sunLyncId,
                'status'    => $response->statusCode,
                'error'     => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve membership records at this time. Please try again later.',
                null,
                502
            );
        }

        $raw         = $this->extractList($response->data, ['memberships', 'clientMemberships', 'ClientMemberships', 'data']);
        $memberships = array_values(array_map(fn (array $m) => $this->normalizeMembership($m), $raw));

        return $this->successResponse([
            'memberships' => $memberships,
            'total'       => count($memberships),
        ], 'Memberships fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/memberships/plans/eft
    // =========================================================================

    public function eftPlans(Request $request): JsonResponse
    {
        $response = $this->membershipService->getEftPlans();

        if ($response->failed()) {
            Log::error('SunLync getEftPlans failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve EFT membership plans at this time. Please try again later.',
                null,
                502
            );
        }

        $raw   = $this->extractList($response->data, ['memberships', 'plans', 'eftPlans', 'data']);
        $plans = array_values(array_map(fn (array $p) => $this->normalizePlan($p), $raw));

        return $this->successResponse([
            'type'  => 'eft',
            'plans' => $plans,
            'total' => count($plans),
        ], 'EFT membership plans fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/memberships/plans/noneft
    // =========================================================================

    public function nonEftPlans(Request $request): JsonResponse
    {
        $response = $this->membershipService->getNonEftPlans();

        if ($response->failed()) {
            Log::error('SunLync getNonEftPlans failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve Non-EFT membership plans at this time. Please try again later.',
                null,
                502
            );
        }

        $raw   = $this->extractList($response->data, ['memberships', 'plans', 'nonEftPlans', 'data']);
        $plans = array_values(array_map(fn (array $p) => $this->normalizePlan($p), $raw));

        return $this->successResponse([
            'type'  => 'noneft',
            'plans' => $plans,
            'total' => count($plans),
        ], 'Non-EFT membership plans fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/memberships/eft-deduct-types
    // =========================================================================

    public function eftDeductTypes(Request $request): JsonResponse
    {
        $response = $this->membershipService->getEftDeductTypes();

        if ($response->failed()) {
            Log::error('SunLync getEftDeductTypes failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve EFT deduct types at this time. Please try again later.',
                null,
                502
            );
        }

        $raw   = $this->extractList($response->data, ['deductTypes', 'eftDeductTypes', 'types', 'data']);
        $types = array_values(array_map(fn (array $t) => $this->normalizeDeductType($t), $raw));

        return $this->successResponse([
            'deduct_types' => $types,
            'total'        => count($types),
        ], 'EFT deduct types fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/memberships/eft-draw-days
    // =========================================================================

    public function eftDrawDays(Request $request): JsonResponse
    {
        $response = $this->membershipService->getEftDrawDays();

        if ($response->failed()) {
            Log::error('SunLync getEftDrawDays failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve EFT draw days at this time. Please try again later.',
                null,
                502
            );
        }

        $days = $this->extractDrawDays($response->data);

        return $this->successResponse([
            'draw_days' => $days,
            'total'     => count($days),
        ], 'EFT draw days fetched successfully');
    }

    // =========================================================================
    // POST /api/v1/memberships/insert
    // =========================================================================

    public function insert(InsertMembershipRequest $request): JsonResponse
    {
        $sunLyncId = $request->user()->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        $response = $this->membershipService->insertMembership(
            clientNumber:     $sunLyncId,
            membershipNumber: $validated['membership_number'],
            storecode:        $validated['storecode']       ?? config('sunlync.default_storecode'),
            employeeNumber:   $validated['employee_number'] ?? config('sunlync.default_empno'),
            drawDay:          $validated['draw_day']        ?? '01',
        );

        if ($response->failed()) {
            Log::error('SunLync insertMembership failed', [
                'user_id'           => $request->user()->id,
                'sun_lync'          => $sunLyncId,
                'membership_number' => $validated['membership_number'],
                'status'            => $response->statusCode,
                'error'             => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to assign membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership assigned successfully',
            201
        );
    }

    // =========================================================================
    // POST /api/v1/memberships/cancel
    // =========================================================================

    public function cancel(CancelMembershipRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $response = $this->membershipService->cancelMembership($validated['membership_id']);

        if ($response->failed()) {
            Log::error('SunLync cancelMembership failed', [
                'user_id'       => $request->user()->id,
                'membership_id' => $validated['membership_id'],
                'status'        => $response->statusCode,
                'error'         => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to cancel membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership cancelled successfully'
        );
    }

    // =========================================================================
    // POST /api/v1/memberships/activate
    // =========================================================================

    public function activate(ActivateMembershipRequest $request): JsonResponse
    {
        $sunLyncId = $request->user()->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        $response = $this->membershipService->activateMembership(
            clientNumber: $sunLyncId,
            membershipId: $validated['membership_id'],
        );

        if ($response->failed()) {
            Log::error('SunLync activateMembership failed', [
                'user_id'       => $request->user()->id,
                'sun_lync'      => $sunLyncId,
                'membership_id' => $validated['membership_id'],
                'status'        => $response->statusCode,
                'error'         => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to activate membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership activated successfully'
        );
    }

    // =========================================================================
    // POST /api/v1/memberships/upgrade
    // =========================================================================

    public function upgrade(UpgradeMembershipRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $response = $this->membershipService->upgradeMembership(
            membershipId:            $validated['membership_id'],
            upgradeMembershipNumber: $validated['upgrade_membership_number'],
            nextDuesAmount:          (float) $validated['next_dues_amount'],
        );

        if ($response->failed()) {
            Log::error('SunLync upgradeMembership failed', [
                'user_id'                   => $request->user()->id,
                'membership_id'             => $validated['membership_id'],
                'upgrade_membership_number' => $validated['upgrade_membership_number'],
                'status'                    => $response->statusCode,
                'error'                     => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to upgrade membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership upgraded successfully'
        );
    }

    // =========================================================================
    // POST /api/v1/memberships/downgrade
    // =========================================================================

    public function downgrade(DowngradeMembershipRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $response = $this->membershipService->downgradeMembership(
            membershipId:              $validated['membership_id'],
            downgradeMembershipNumber: $validated['downgrade_membership_number'],
            nextDuesAmount:            (float) $validated['next_dues_amount'],
        );

        if ($response->failed()) {
            Log::error('SunLync downgradeMembership failed', [
                'user_id'                     => $request->user()->id,
                'membership_id'               => $validated['membership_id'],
                'downgrade_membership_number' => $validated['downgrade_membership_number'],
                'status'                      => $response->statusCode,
                'error'                       => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to downgrade membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership downgraded successfully'
        );
    }

    // =========================================================================
    // POST /api/v1/memberships/unfreeze
    // =========================================================================

    public function unfreeze(UnfreezeMembershipRequest $request): JsonResponse
    {
        $sunLyncId = $request->user()->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        $response = $this->membershipService->unfreezeMembership(
            clientNumber:        $sunLyncId,
            membershipId:        $validated['membership_id'],
            incAffiliatedPackage: (int) $validated['inc_affiliated_package'],
        );

        if ($response->failed()) {
            Log::error('SunLync unfreezeMembership failed', [
                'user_id'                => $request->user()->id,
                'sun_lync'               => $sunLyncId,
                'membership_id'          => $validated['membership_id'],
                'inc_affiliated_package' => $validated['inc_affiliated_package'],
                'status'                 => $response->statusCode,
                'error'                  => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to unfreeze membership at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Membership unfrozen successfully'
        );
    }

    // =========================================================================
    // GET /api/v1/memberships/legacy/{clientnumber}
    // =========================================================================

    public function legacyInfo(Request $request, string $clientnumber): JsonResponse
    {
        $response = $this->membershipService->getLegacyMembershipInfo($clientnumber);

        if ($response->failed()) {
            Log::warning('SunLync getLegacyMembershipInfo failed', [
                'user_id'      => $request->user()->id,
                'clientnumber' => $clientnumber,
                'status'       => $response->statusCode,
                'error'        => $response->error,
            ]);

            return $this->errorResponse(
                'Unable to retrieve legacy membership info at this time. Please try again later.',
                null,
                502
            );
        }

        return $this->successResponse(
            $response->data ?: null,
            'Legacy membership info fetched successfully'
        );
    }

    // =========================================================================
    // Normalization helpers
    // =========================================================================

    /**
     * Normalize a single client membership record.
     * Keys are flexible — SunLync field names may vary across API versions.
     */
    private function normalizeMembership(array $m): array
    {
        return [
            'membership_id'     => $this->str($m['membershipId']     ?? $m['MembershipId']     ?? null),
            'membership_number' => $this->str($m['membershipNumber'] ?? $m['MembershipNumber'] ?? null),
            'membership_name'   => $this->str($m['membershipName']   ?? $m['MembershipName']   ?? $m['name'] ?? null),
            'status'            => $this->str($m['status']           ?? $m['membershipStatus'] ?? $m['Status'] ?? null),
            'start_date'        => $this->str($m['startDate']        ?? $m['StartDate']        ?? null),
            'end_date'          => $this->str($m['endDate']          ?? $m['EndDate']          ?? null),
            'next_dues_date'    => $this->str($m['nextDuesDate']     ?? $m['NextDuesDate']     ?? null),
            'dues_amount'       => isset($m['duesAmount'])       ? (float) $m['duesAmount']       : (isset($m['DuesAmount'])       ? (float) $m['DuesAmount']       : null),
            'next_dues_amount'  => isset($m['nextDuesAmount'])   ? (float) $m['nextDuesAmount']   : (isset($m['NextDuesAmount'])   ? (float) $m['NextDuesAmount']   : null),
            'draw_day'          => $this->str($m['drawDay']          ?? $m['DrawDay']          ?? null),
            'store_code'        => $this->str($m['storeCode']        ?? $m['storecode']        ?? $m['StoreCode']  ?? null),
            'employee_number'   => $this->str($m['employeeNumber']   ?? $m['EmployeeNumber']   ?? null),
            'is_eft'            => isset($m['isEFT'])    ? (bool) $m['isEFT']    : (isset($m['IsEFT'])    ? (bool) $m['IsEFT']    : null),
            'is_active'         => isset($m['isActive']) ? (bool) $m['isActive'] : (isset($m['IsActive']) ? (bool) $m['IsActive'] : null),
        ];
    }

    /**
     * Normalize a single membership plan definition (EFT or Non-EFT).
     */
    private function normalizePlan(array $p): array
    {
        return [
            'membership_number' => $this->str($p['membershipNumber'] ?? $p['MembershipNumber'] ?? $p['id'] ?? null),
            'name'              => $this->str($p['membershipName']   ?? $p['MembershipName']   ?? $p['name'] ?? null),
            'dues_amount'       => isset($p['duesAmount'])    ? (float) $p['duesAmount']    : (isset($p['DuesAmount'])    ? (float) $p['DuesAmount']    : null),
            'description'       => $this->str($p['description']     ?? $p['Description']     ?? null),
            'type'              => $this->str($p['type']             ?? $p['membershipType']  ?? $p['MembershipType'] ?? null),
            'store_code'        => $this->str($p['storeCode']        ?? $p['storecode']       ?? $p['StoreCode'] ?? null),
            'is_active'         => isset($p['isActive']) ? (bool) $p['isActive'] : (isset($p['IsActive']) ? (bool) $p['IsActive'] : null),
        ];
    }

    /**
     * Normalize a single EFT deduct type entry.
     */
    private function normalizeDeductType(array $t): array
    {
        return [
            'id'   => $this->str($t['id']   ?? $t['deductTypeId'] ?? $t['DeductTypeId'] ?? null),
            'name' => $this->str($t['name'] ?? $t['deductType']   ?? $t['DeductType']   ?? null),
            'code' => $this->str($t['code'] ?? $t['typeCode']     ?? $t['TypeCode']     ?? null),
        ];
    }

    /**
     * Extract draw days from the SunLync response.
     *
     * SunLync may return a flat list of strings/ints, or an array of objects.
     * This returns a sorted, deduplicated list of two-digit string day values.
     */
    private function extractDrawDays(array $data): array
    {
        $candidates = ['drawDays', 'DrawDays', 'days', 'data'];

        foreach ($candidates as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                $raw = $data[$key];
                break;
            }
        }

        if (!isset($raw)) {
            $raw = isset($data[0]) ? $data : [];
        }

        $days = [];
        foreach ($raw as $item) {
            if (is_scalar($item)) {
                $days[] = str_pad((string) $item, 2, '0', STR_PAD_LEFT);
            } elseif (is_array($item)) {
                $val = $item['day'] ?? $item['drawDay'] ?? $item['value'] ?? null;
                if ($val !== null) {
                    $days[] = str_pad((string) $val, 2, '0', STR_PAD_LEFT);
                }
            }
        }

        sort($days);
        return array_values(array_unique($days));
    }

    /**
     * Extract a list from a SunLync response body by trying candidate keys.
     * Falls back to the data itself if it is already a numeric array.
     */
    private function extractList(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return $data[$key];
            }
        }

        return isset($data[0]) && is_array($data[0]) ? $data : [];
    }

    /** Return trimmed string or null if empty/null. */
    private function str(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : null;
    }
}
