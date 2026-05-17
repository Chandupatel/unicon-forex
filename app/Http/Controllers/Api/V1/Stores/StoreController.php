<?php

namespace App\Http\Controllers\Api\V1\Stores;

use App\Http\Controllers\Controller;
use App\Services\SunLync\SunLyncStoreService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * V1 Stores controller.
 *
 * GET /api/v1/stores
 *   — Requires authentication (auth:sanctum)
 *   — Fetches store list from SunLync via SunLyncStoreService
 *   — Normalizes the 24-field raw SunLync response into a structured,
 *     frontend-friendly shape (grouped address / contact / hours / tax_rates)
 *   — Handles empty strings, trailing dashes in zip codes, null values
 */
class StoreController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SunLyncStoreService $storeService) {}

    // =========================================================================
    // GET /api/v1/stores
    // =========================================================================

    public function index(Request $request): JsonResponse
    {
        $sunlyncResponse = $this->storeService->getStoreList();

        if ($sunlyncResponse->failed()) {
            Log::error('SunLync getStoreList failed', [
                'user_id' => $request->user()->id,
                'status'  => $sunlyncResponse->statusCode,
                'error'   => $sunlyncResponse->error,
            ]);

            return $this->errorResponse(
                'Unable to fetch store list at this time. Please try again later.',
                null,
                502
            );
        }

        $rawStores     = $sunlyncResponse->data['stores'] ?? [];
        $normalizedStores = array_values(array_map(
            fn (array $store) => $this->normalizeStore($store),
            $rawStores
        ));

        return $this->successResponse([
            'stores' => $normalizedStores,
            'total'  => count($normalizedStores),
        ], 'Store list fetched successfully');
    }

    // =========================================================================
    // Normalization
    // =========================================================================

    /**
     * Normalize a single raw SunLync store record.
     *
     * Transformations applied:
     *  - Empty strings → null
     *  - Zip trailing dash stripped  ("45459-" → "45459")
     *  - storeLocation 'z' prefix stripped (internal sort marker)
     *  - Related fields grouped: address / contact / hours / tax_rates
     *  - Tax rate secondary fields (rate2/rate3) included only when non-zero
     *  - Full formatted address built from available components
     *  - dateOpened returned as-is (null in almost all records)
     */
    private function normalizeStore(array $store): array
    {
        return [
            'id'         => $store['storeCode'],
            'store_code' => $store['storeCode'],
            'name'       => $this->str($store['salonName']),
            'location'   => $this->cleanLocation($store['storeLocation'] ?? ''),

            'address' => $this->buildAddress($store),
            'contact' => $this->buildContact($store),
            'hours'   => $this->buildHours($store),
            'tax'     => $this->buildTax($store),

            'date_opened' => $this->str($store['dateOpened'] ?? null),
        ];
    }

    private function buildAddress(array $store): array
    {
        $line1 = $this->str($store['address1'] ?? null);
        $line2 = $this->str($store['address2'] ?? null);
        $city  = $this->str($store['city']  ?? null);
        $state = $this->str($store['state'] ?? null);
        $zip   = $this->cleanZip($store['zip'] ?? null);

        return [
            'line1'          => $line1,
            'line2'          => $line2,
            'city'           => $city,
            'state'          => $state,
            'zip'            => $zip,
            'formatted'      => $this->buildFormattedAddress($line1, $line2, $city, $state, $zip),
        ];
    }

    private function buildContact(array $store): array
    {
        return [
            'phone'   => $this->str($store['phone']   ?? null),
            'email'   => $this->str($store['email']   ?? null),
            'manager' => $this->str($store['manager'] ?? null),
        ];
    }

    private function buildHours(array $store): array
    {
        return [
            'open'  => $this->str($store['startTime'] ?? null),
            'close' => $this->str($store['endTime']   ?? null),
        ];
    }

    private function buildTax(array $store): array
    {
        $tax = [
            'product_rate'  => (float) ($store['productTaxRate']  ?? 0),
            'service_rate'  => (float) ($store['serviceTaxRate']  ?? 0),
            'tanning_rate'  => (float) ($store['tanTaxRate']      ?? 0),
            'tax1_name'     => $this->str($store['tax1Name']      ?? null),
        ];

        // Only include secondary/tertiary rates when they carry a non-zero value
        if (($store['productTaxRate2'] ?? 0) != 0) {
            $tax['product_rate2'] = (float) $store['productTaxRate2'];
        }
        if (($store['productTaxRate3'] ?? 0) != 0) {
            $tax['product_rate3'] = (float) $store['productTaxRate3'];
        }
        if (($store['serviceTaxRate2'] ?? 0) != 0) {
            $tax['service_rate2'] = (float) $store['serviceTaxRate2'];
        }
        if (($store['serviceTaxRate3'] ?? 0) != 0) {
            $tax['service_rate3'] = (float) $store['serviceTaxRate3'];
        }
        if ($this->str($store['tax2Name'] ?? null)) {
            $tax['tax2_name'] = $store['tax2Name'];
        }
        if ($this->str($store['tax3Name'] ?? null)) {
            $tax['tax3_name'] = $store['tax3Name'];
        }

        return $tax;
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /** Return trimmed string or null if empty/null. */
    private function str(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Strip the trailing dash SunLync appends to many zip codes.
     * "45459-" → "45459", "60540-2214" stays as-is (valid ZIP+4).
     */
    private function cleanZip(?string $zip): ?string
    {
        $zip = $this->str($zip);
        if ($zip === null) {
            return null;
        }
        // Remove trailing dash only (not mid-string dashes in ZIP+4 format)
        return rtrim($zip, '-') ?: null;
    }

    /**
     * SunLync prefixes some storeLocation names with 'z' to push inactive
     * locations to the bottom of alphabetical sorts. Strip that prefix.
     */
    private function cleanLocation(string $location): ?string
    {
        $clean = $this->str($location);
        if ($clean === null) {
            return null;
        }
        // Strip leading 'z' sort prefix (e.g. "zDayton Centerville" → "Dayton Centerville")
        if (str_starts_with($clean, 'z') && strlen($clean) > 1 && ctype_upper($clean[1])) {
            $clean = substr($clean, 1);
        }
        return trim($clean) ?: null;
    }

    /**
     * Build a single human-readable address string from available components.
     * Returns null when no address components are present.
     */
    private function buildFormattedAddress(
        ?string $line1,
        ?string $line2,
        ?string $city,
        ?string $state,
        ?string $zip
    ): ?string {
        $parts = array_filter([
            implode(' ', array_filter([$line1, $line2])),
            implode(', ', array_filter([$city, implode(' ', array_filter([$state, $zip]))])),
        ]);

        return !empty($parts) ? implode(', ', $parts) : null;
    }
}
