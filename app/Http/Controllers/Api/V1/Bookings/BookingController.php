<?php

namespace App\Http\Controllers\Api\V1\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Bookings\CreateBookingRequest;
use App\Http\Requests\Api\V1\Bookings\GetMyBookingsRequest;
use App\Http\Requests\Api\V1\Bookings\GetTranHistoryRequest;
use App\Services\SunLync\SunLyncBookingService;
use App\Services\SunLync\SunLyncResponse;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * V1 Bookings controller.
 *
 * All endpoints require a valid Sanctum Bearer token (auth:sanctum).
 * clientNumber is always derived from the authenticated user's sun_lync_user_id —
 * never accepted from the request body — to prevent cross-client data access.
 *
 * SunLync 404 semantics (important):
 *   SunLync returns HTTP 404 to mean "no records found" on several client
 *   endpoints (clientmemberships, clientpackages, transactionhistory). This is
 *   NOT a missing endpoint — it is an empty-result signal. Every failed()
 *   check in this controller distinguishes 404 (empty / no-membership) from
 *   0 / other status codes (actual service failure → 502).
 *
 * Routes (prefix: /api/v1/bookings):
 *   POST /create-booking         — create a tanning session (2-step: check membership → insert transaction)
 *   GET  /get-bookings           — available packages for the authenticated client
 *   GET  /get-my-bookings        — tanning session history (tranType=T) within a date range
 *   GET  /get-tran-history       — full transaction history (T,R,P,M) within a date range
 *   GET  /get-membership-status  — current membership records for the authenticated client
 */
class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SunLyncBookingService $bookingService) {}

    // =========================================================================
    // POST /api/v1/bookings/create-booking
    // =========================================================================

    /**
     * Create a tanning session booking.
     *
     * Flow:
     *   Step 1 — GET clientmemberships → find the first active membership → extract membershipId
     *            SunLync 404 here = "no memberships" → reject with 400 (not 502)
     *   Step 2 — POST inserttransaction → create the tanning session
     *
     * Rejected with 400 when the client has no active membership.
     */
    public function createBooking(CreateBookingRequest $request): JsonResponse
    {
        $user      = $request->user();
        $sunLyncId = $user->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        // ── Step 1: Check active membership ──────────────────────────────────
        $membershipResponse = $this->bookingService->getClientMemberships($sunLyncId);

        if ($membershipResponse->failed()) {
            // SunLync returns 404 with "No Client memberships found" when the
            // client exists but has no membership records — treat as no membership,
            // not as a service failure.
            if ($membershipResponse->statusCode === 404) {
                return $this->errorResponse('No active membership. Booking rejected.', null, 400);
            }

            Log::error('SunLync getClientMemberships failed (create-booking)', [
                'user_id'  => $user->id,
                'sun_lync' => $sunLyncId,
                'status'   => $membershipResponse->statusCode,
                'error'    => $membershipResponse->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $membershipId = $this->extractActiveMembershipId($membershipResponse->data);

        if ($membershipId === null) {
            return $this->errorResponse('No active membership. Booking rejected.', null, 400);
        }

        // ── Step 2: Insert transaction ────────────────────────────────────────
        $transactionResponse = $this->bookingService->insertTransaction(
            clientNumber:   $sunLyncId,
            storecode:      $validated['storecode'],
            employeeNumber: $validated['employeeNumber'],
            productNumber:  $validated['productNumber'],
            pricePerUnit:   (float) $validated['pricePerUnit'],
            tax1:           (float) $validated['tax1'],
            membershipId:   $membershipId,
        );

        if ($transactionResponse->failed()) {
            Log::error('SunLync insertTransaction failed (create-booking)', [
                'user_id'       => $user->id,
                'sun_lync'      => $sunLyncId,
                'membership_id' => $membershipId,
                'storecode'     => $validated['storecode'],
                'status'        => $transactionResponse->statusCode,
                'error'         => $transactionResponse->error,
            ]);

            $sunlyncMessage = $this->extractSunLyncErrorMessage($transactionResponse->data);

            return $this->errorResponse(
                $sunlyncMessage ?? 'SunLync service unavailable.',
                null,
                $sunlyncMessage ? 500 : 502
            );
        }

        return $this->successResponse([
            'membershipId' => $membershipId,
            'storecode'    => $validated['storecode'],
        ], 'Booking created successfully', 201);
    }

    // =========================================================================
    // GET /api/v1/bookings/get-bookings
    // =========================================================================

    /**
     * Returns available packages (sessions/visits) for the authenticated client.
     * SunLync: GET /slapi/clients/clientpackages
     *
     * SunLync 404 = client has no packages → return empty list (not 502).
     */
    public function getBookings(Request $request): JsonResponse
    {
        $user      = $request->user();
        $sunLyncId = $user->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $response = $this->bookingService->getClientPackages($sunLyncId);

        if ($response->failed()) {
            if ($response->statusCode === 404) {
                return $this->successResponse([
                    'packages' => [],
                    'total'    => 0,
                ], 'Packages fetched successfully');
            }

            Log::error('SunLync getClientPackages failed', [
                'user_id'  => $user->id,
                'sun_lync' => $sunLyncId,
                'status'   => $response->statusCode,
                'error'    => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $packages = $this->extractList($response->data, ['packages', 'clientPackages', 'ClientPackages', 'data']);

        return $this->successResponse([
            'packages' => $packages,
            'total'    => count($packages),
        ], 'Packages fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/bookings/get-my-bookings
    // =========================================================================

    /**
     * Returns tanning session history (tranType=T) within the given date range.
     * SunLync: GET /slapi/clients/transactionhistory?trantypes=T
     *
     * SunLync 404 = no transactions in range → return empty list (not 502).
     */
    public function getMyBookings(GetMyBookingsRequest $request): JsonResponse
    {
        $user      = $request->user();
        $sunLyncId = $user->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        $response = $this->bookingService->getTransactionHistory(
            clientNumber: $sunLyncId,
            startDate:    $validated['startdate'],
            endDate:      $validated['enddate'],
            tranTypes:    'T',
        );

        if ($response->failed()) {
            if ($response->statusCode === 404) {
                return $this->successResponse([
                    'bookings' => [],
                    'total'    => 0,
                ], 'Booking history fetched successfully');
            }

            Log::error('SunLync getTransactionHistory (T) failed', [
                'user_id'   => $user->id,
                'sun_lync'  => $sunLyncId,
                'startdate' => $validated['startdate'],
                'enddate'   => $validated['enddate'],
                'status'    => $response->statusCode,
                'error'     => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $bookings = $this->extractList(
            $response->data,
            ['transactions', 'transactionHistory', 'TransactionHistory', 'bookings', 'data']
        );

        return $this->successResponse([
            'bookings' => $bookings,
            'total'    => count($bookings),
        ], 'Booking history fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/bookings/get-tran-history
    // =========================================================================

    /**
     * Returns complete transaction history (T, R, P, M) within the given date range.
     * SunLync: GET /slapi/clients/transactionhistory?trantypes=T,R,P,M
     *
     * SunLync 404 = no transactions in range → return empty list (not 502).
     */
    public function getTranHistory(GetTranHistoryRequest $request): JsonResponse
    {
        $user      = $request->user();
        $sunLyncId = $user->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $validated = $request->validated();

        $response = $this->bookingService->getTransactionHistory(
            clientNumber: $sunLyncId,
            startDate:    $validated['startdate'],
            endDate:      $validated['enddate'],
            tranTypes:    'T,R,P,M',
        );

        if ($response->failed()) {
            if ($response->statusCode === 404) {
                return $this->successResponse([
                    'transactions' => [],
                    'total'        => 0,
                ], 'Transaction history fetched successfully');
            }

            Log::error('SunLync getTransactionHistory (T,R,P,M) failed', [
                'user_id'   => $user->id,
                'sun_lync'  => $sunLyncId,
                'startdate' => $validated['startdate'],
                'enddate'   => $validated['enddate'],
                'status'    => $response->statusCode,
                'error'     => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $transactions = $this->extractList(
            $response->data,
            ['transactions', 'transactionHistory', 'TransactionHistory', 'data']
        );

        return $this->successResponse([
            'transactions' => $transactions,
            'total'        => count($transactions),
        ], 'Transaction history fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/bookings/get-membership-status
    // =========================================================================

    /**
     * Returns current membership status for the authenticated client.
     * SunLync: GET /slapi/clients/clientmemberships
     *
     * SunLync 404 = client has no membership records → return empty list (not 502).
     */
    public function getMembershipStatus(Request $request): JsonResponse
    {
        $user      = $request->user();
        $sunLyncId = $user->sun_lync_user_id;

        if (empty($sunLyncId)) {
            return $this->errorResponse(
                'Your account is not linked to a SunLync profile. Please contact support.',
                null,
                422
            );
        }

        $response = $this->bookingService->getClientMemberships($sunLyncId);

        if ($response->failed()) {
            if ($response->statusCode === 404) {
                return $this->successResponse([
                    'memberships' => [],
                    'total'       => 0,
                ], 'Membership status fetched successfully');
            }

            Log::error('SunLync getClientMemberships failed (get-membership-status)', [
                'user_id'  => $user->id,
                'sun_lync' => $sunLyncId,
                'status'   => $response->statusCode,
                'error'    => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $memberships = $this->extractList(
            $response->data,
            ['memberships', 'clientMemberships', 'ClientMemberships', 'data']
        );

        return $this->successResponse([
            'memberships' => $memberships,
            'total'       => count($memberships),
        ], 'Membership status fetched successfully');
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Scan the SunLync clientmemberships response and return the membershipId
     * of the first active membership, or null if none is found.
     *
     * SunLync may signal an active membership via:
     *   - isActive: true / IsActive: true
     *   - status:   "Active" (case-insensitive)
     *   - membershipStatus: "Active" (case-insensitive)
     */
    private function extractActiveMembershipId(array $data): ?string
    {
        $list = $this->extractList(
            $data,
            ['memberships', 'clientMemberships', 'ClientMemberships', 'data']
        );

        foreach ($list as $membership) {
            if (!is_array($membership)) {
                continue;
            }

            $isActive = $membership['isActive'] ?? $membership['IsActive'] ?? null;
            if ($isActive === true || $isActive === 1 || $isActive === '1') {
                return $this->extractMembershipId($membership);
            }

            $status = $membership['status']
                ?? $membership['Status']
                ?? $membership['membershipStatus']
                ?? $membership['MembershipStatus']
                ?? null;

            if ($status !== null && strtolower(trim((string) $status)) === 'active') {
                return $this->extractMembershipId($membership);
            }
        }

        return null;
    }

    private function extractMembershipId(array $membership): ?string
    {
        $id = $membership['membershipId']
            ?? $membership['MembershipId']
            ?? $membership['id']
            ?? null;

        return $id !== null ? (string) $id : null;
    }

    /**
     * Extract a list from a SunLync response body by trying candidate keys.
     * Falls back to the data itself when it is already a numeric array.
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

    /**
     * Extract an error message string from a SunLync error response body.
     * Returns null when the body carries no readable message.
     */
    private function extractSunLyncErrorMessage(array $data): ?string
    {
        $message = $data['message'] ?? $data['Message'] ?? $data['error'] ?? $data['Error'] ?? null;

        if ($message === null) {
            return null;
        }

        $trimmed = trim((string) $message);

        return $trimmed !== '' ? $trimmed : null;
    }
}
