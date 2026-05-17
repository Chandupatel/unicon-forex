<?php

namespace App\Services\SunLync;

/**
 * SunLync Stores module — wraps /slapi/stores/* endpoints.
 *
 * All store-related SunLync operations belong here. New store-module
 * endpoints (e.g. store detail, store hours) should be added as methods
 * on this class, keeping the calling controllers thin and testable.
 */
class SunLyncStoreService
{
    public function __construct(private readonly SunLyncClient $client) {}

    /**
     * Fetch the complete store list from SunLync.
     *
     * SunLync endpoint: GET /slapi/stores/storelist
     * Returns raw SunLyncResponse — normalization is done in the controller.
     */
    public function getStoreList(): SunLyncResponse
    {
        return $this->client->get('/stores/storelist');
    }
}
