<?php

namespace App\Services\SunLync;

/**
 * SunLync Legacy module — wraps /slapi/legacy/* endpoints.
 *
 * The legacy endpoints expose older SunLync APIs that predate the v2 structure.
 * Some may not be enabled on every SunLync installation; where a known
 * equivalent endpoint exists it is used as an automatic fallback.
 *
 * All methods return a raw SunLyncResponse. Normalization and presentation
 * are handled by the calling controller, keeping the service layer
 * free of frontend concerns.
 */
class SunLyncLegacyService
{
    public function __construct(private readonly SunLyncClient $client) {}

    /**
     * Fetch the full list of skin types from SunLync.
     *
     * Primary  : GET /slapi/legacy/GenericGetSkinTypeList
     * Fallback : GET /slapi/setup/skintypes
     *            (used when the legacy endpoint is not enabled on the
     *            SunLync instance — both return equivalent skin type data)
     *
     * @return SunLyncResponse  raw response; normalize in the controller
     */
    public function getSkinTypes(): SunLyncResponse
    {
        $response = $this->client->get('/legacy/GenericGetSkinTypeList');

        // Fallback: if the legacy endpoint is unavailable on this SunLync
        // installation (404 = not routed, 0 = connection dropped), try the
        // equivalent setup endpoint which returns the same skin type data.
        if ($response->failed() && in_array($response->statusCode, [404, 0], true)) {
            $response = $this->client->get('/setup/skintypes');
        }

        return $response;
    }
}
