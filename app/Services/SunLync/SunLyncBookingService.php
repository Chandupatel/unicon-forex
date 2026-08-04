<?php

namespace App\Services\SunLync;

/**
 * SunLync Bookings module.
 *
 * Wraps all /slapi/clients/* endpoints used by the booking flow:
 *   clientmemberships, inserttransaction, clientpackages, transactionhistory.
 *
 * All methods return a SunLyncResponse — callers must check ->failed().
 */
class SunLyncBookingService
{
    public function __construct(private readonly SunLyncClient $client) {}

    /**
     * GET /slapi/clients/clientmemberships?clientnumber={clientNumber}
     */
    public function getClientMemberships(string $clientNumber): SunLyncResponse
    {
        return $this->client->get('/clients/clientmemberships', [
            'clientnumber' => $clientNumber,
        ]);
    }

    /**
     * POST /slapi/clients/inserttransaction
     *
     * Creates a tanning-session transaction (tranType=T).
     * amount is computed as pricePerUnit × 1 (always 1 unit per booking).
     */
    public function insertTransaction(
        string $clientNumber,
        string $storecode,
        string $employeeNumber,
        string $productNumber,
        float  $pricePerUnit,
        float  $tax1,
        string $membershipId
    ): SunLyncResponse {
        return $this->client->post('/clients/inserttransaction', [
            'clientNumber'   => $clientNumber,
            'storecode'      => $storecode,
            'employeeNumber' => $employeeNumber,
            'lineItems'      => [
                [
                    'tranType'      => 'T',
                    'description'   => 'Tanning Session Booking',
                    'pricePerUnit'  => $pricePerUnit,
                    'units'         => 1,
                    'tax1'          => $tax1,
                    'tax2'          => 0.0,
                    'tax3'          => 0.0,
                    'amount'        => $pricePerUnit,
                    'membershipId'  => $membershipId,
                    'packageId'     => null,
                    'productNumber' => $productNumber,
                ],
            ],
        ]);
    }

    /**
     * GET /slapi/clients/clientpackages?clientnumber={clientNumber}
     *
     * Returns available packages (sessions/visits) for a client.
     */
    public function getClientPackages(string $clientNumber): SunLyncResponse
    {
        return $this->client->get('/clients/clientpackages', [
            'clientnumber' => $clientNumber,
        ]);
    }

    /**
     * GET /slapi/clients/transactionhistory
     *
     * @param  string  $tranTypes  Comma-separated codes: T, R, P, M
     */
    public function getTransactionHistory(
        string $clientNumber,
        string $startDate,
        string $endDate,
        string $tranTypes
    ): SunLyncResponse {
        return $this->client->get('/clients/transactionhistory', [
            'clientnumber'  => $clientNumber,
            'startdate'     => $startDate,
            'enddate'       => $endDate,
            'includedetail' => 1,
            'trantypes'     => $tranTypes,
        ]);
    }
}
