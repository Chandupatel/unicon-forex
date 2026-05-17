<?php

namespace App\Http\Controllers\Api\V1\SkinTypes;

use App\Http\Controllers\Controller;
use App\Services\SunLync\SunLyncLegacyService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * V1 Skin Types controller.
 *
 * GET /api/v1/skin-types
 *   — Requires authentication (auth:sanctum)
 *   — Requires the authenticated user to have a sun_lync_user_id
 *   — Fetches skin type list from SunLync via SunLyncLegacyService
 *   — Normalizes and returns a frontend-friendly response
 */
class SkinTypeController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SunLyncLegacyService $legacyService) {}

    // =========================================================================
    // GET /api/v1/skin-types
    // =========================================================================

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Confirm the user has completed SunLync registration before
        // making SunLync data requests on their behalf.
        if (!$user->sun_lync_user_id) {
            Log::warning('Skin types requested by user without sun_lync_user_id', [
                'user_id' => $user->id,
                'email'   => $user->email,
            ]);

            return $this->errorResponse(
                'Your account is not yet linked to SunLync. Please complete your profile setup.',
                null,
                403
            );
        }

        $sunlyncResponse = $this->legacyService->getSkinTypes();

        if ($sunlyncResponse->failed()) {
            Log::error('SunLync getSkinTypes failed', [
                'user_id'        => $user->id,
                'sun_lync_user_id' => $user->sun_lync_user_id,
                'status'         => $sunlyncResponse->statusCode,
                'error'          => $sunlyncResponse->error,
            ]);

            return $this->errorResponse(
                'Unable to fetch skin types at this time. Please try again later.',
                null,
                502
            );
        }

        $skinTypes = $this->normalizeSkinTypes($sunlyncResponse->data);

        return $this->successResponse([
            'skin_types' => $skinTypes,
            'total'      => count($skinTypes),
        ], 'Skin types fetched successfully');
    }

    // =========================================================================

    /**
     * Normalize the raw SunLync response into a consistent frontend shape.
     *
     * SunLync can return skin types under different keys depending on which
     * endpoint responded:
     *   /legacy/GenericGetSkinTypeList → may use 'skinTypeList' or a root array
     *   /setup/skintypes               → uses 'skinTypes'
     *
     * Normalized output per item:
     *   id          — SunLync internal type number (use for future API calls)
     *   name        — Human-readable skin type name
     *   type_number — Same as id, kept for explicit SunLync reference
     */
    private function normalizeSkinTypes(array $data): array
    {
        // Locate the list regardless of which key SunLync used
        $rawList = $data['skinTypes']
            ?? $data['skinTypeList']
            ?? $data['SkinTypes']
            ?? $data['skin_types']
            ?? (isset($data[0]) ? $data : []);

        if (empty($rawList) || !is_array($rawList)) {
            return [];
        }

        return array_values(array_map(function (array $item): array {
            $id   = $item['typeNumber']   ?? $item['TypeNumber']  ?? $item['id']   ?? null;
            $name = $item['Description']  ?? $item['description'] ?? $item['name'] ?? null;

            return [
                'id'          => $id,
                'name'        => $name !== null ? trim($name) : null,
                'type_number' => $id,
            ];
        }, $rawList));
    }
}
