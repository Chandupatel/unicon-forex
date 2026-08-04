<?php

namespace App\Services\SunLync;

/**
 * SunLync Shop / Store module — V2 API.
 *
 * Wraps all setup and store-scoped lookup endpoints used by the customer-facing
 * shop screen. All methods return a raw SunLyncResponse; normalization and
 * presentation are the caller's responsibility.
 *
 * Global endpoints (no storecode required):
 *   getStoreList, getSkinTypes, getProfileQuestions, getPackageList
 *
 * Store-scoped endpoints (storecode required):
 *   getEmployees, getProducts, getPaymentTypes, getPaymentGateway
 */
class SunLyncShopService
{
    public function __construct(private readonly SunLyncClient $client) {}

    // ── Global — no storecode ─────────────────────────────────────────────────

    /** GET /slapi/stores/storelist */
    public function getStoreList(): SunLyncResponse
    {
        return $this->client->get('/stores/storelist');
    }

    /** GET /slapi/setup/skintypes */
    public function getSkinTypes(): SunLyncResponse
    {
        return $this->client->get('/setup/skintypes');
    }

    /** GET /slapi/setup/profilequestions */
    public function getProfileQuestions(): SunLyncResponse
    {
        return $this->client->get('/setup/profilequestions');
    }

    /** GET /slapi/packages/packagelist */
    public function getPackageList(): SunLyncResponse
    {
        return $this->client->get('/packages/packagelist');
    }

    // ── Store-scoped — storecode required ─────────────────────────────────────

    /** GET /slapi/setup/employees/?storecode={storecode} */
    public function getEmployees(string $storecode): SunLyncResponse
    {
        return $this->client->get('/setup/employees/', ['storecode' => $storecode]);
    }

    /** GET /slapi/setup/getproducts/?storecode={storecode} */
    public function getProducts(string $storecode): SunLyncResponse
    {
        return $this->client->get('/setup/getproducts/', ['storecode' => $storecode]);
    }

    /** GET /slapi/setup/paymenttypes/?storecode={storecode} */
    public function getPaymentTypes(string $storecode): SunLyncResponse
    {
        return $this->client->get('/setup/paymenttypes/', ['storecode' => $storecode]);
    }

    /**
     * GET /slapi/setup/getslimcdcredentials/?storecode={storecode}&type={type}
     *
     * @param  string  $type  "POS" for in-store terminal, "Web" for online/app payments
     */
    public function getPaymentGateway(string $storecode, string $type): SunLyncResponse
    {
        return $this->client->get('/setup/getslimcdcredentials/', [
            'storecode' => $storecode,
            'type'      => $type,
        ]);
    }
}
