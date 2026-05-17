<?php

namespace App\Services\SunLync;

/**
 * SunLync Memberships module.
 *
 * Wraps all /slapi/memberships/* and membership-related /slapi/clients/* endpoints.
 * New membership endpoints should be added here — keep controllers thin.
 */
class SunLyncMembershipService
{
    public function __construct(private readonly SunLyncClient $client) {}

    // -------------------------------------------------------------------------
    // Client membership queries
    // -------------------------------------------------------------------------

    /**
     * Get all membership records for a client.
     * SunLync: GET /slapi/clients/clientmemberships?clientnumber={clientNumber}
     */
    public function getClientMemberships(string $clientNumber): SunLyncResponse
    {
        return $this->client->get('/clients/clientmemberships', ['clientnumber' => $clientNumber]);
    }

    // -------------------------------------------------------------------------
    // Membership plan listings (reference / lookup data)
    // -------------------------------------------------------------------------

    /** SunLync: GET /slapi/memberships/eft */
    public function getEftPlans(): SunLyncResponse
    {
        return $this->client->get('/memberships/eft');
    }

    /** SunLync: GET /slapi/memberships/noneft */
    public function getNonEftPlans(): SunLyncResponse
    {
        return $this->client->get('/memberships/noneft');
    }

    /** SunLync: GET /slapi/memberships/eftdeducttypes */
    public function getEftDeductTypes(): SunLyncResponse
    {
        return $this->client->get('/memberships/eftdeducttypes');
    }

    /** SunLync: GET /slapi/memberships/eftdrawdays */
    public function getEftDrawDays(): SunLyncResponse
    {
        return $this->client->get('/memberships/eftdrawdays');
    }

    // -------------------------------------------------------------------------
    // Membership lifecycle operations
    // -------------------------------------------------------------------------

    /**
     * Assign a new membership plan to a client.
     * SunLync: POST /slapi/clients/insertmembership
     */
    public function insertMembership(
        string $clientNumber,
        string $membershipNumber,
        string $storecode,
        string $employeeNumber,
        string $drawDay
    ): SunLyncResponse {
        return $this->client->post('/clients/insertmembership', [
            'clientNumber'     => $clientNumber,
            'membershipNumber' => $membershipNumber,
            'storecode'        => $storecode,
            'employeeNumber'   => $employeeNumber,
            'drawDay'          => $drawDay,
        ]);
    }

    /**
     * Cancel an active membership.
     * SunLync: POST /slapi/clients/cancelmembership
     */
    public function cancelMembership(string $membershipId): SunLyncResponse
    {
        return $this->client->post('/clients/cancelmembership', [
            'membershipId' => $membershipId,
        ]);
    }

    /**
     * Reactivate a cancelled/inactive membership.
     * SunLync: POST /slapi/clients/activatemembership
     */
    public function activateMembership(string $clientNumber, string $membershipId): SunLyncResponse
    {
        return $this->client->post('/clients/activatemembership', [
            'clientNumber' => $clientNumber,
            'membershipId' => $membershipId,
        ]);
    }

    /**
     * Upgrade a membership to a higher-tier plan.
     * SunLync: POST /slapi/clients/upgrademembership
     */
    public function upgradeMembership(
        string $membershipId,
        string $upgradeMembershipNumber,
        float  $nextDuesAmount
    ): SunLyncResponse {
        return $this->client->post('/clients/upgrademembership', [
            'membershipId'            => $membershipId,
            'upgradeMembershipNumber' => $upgradeMembershipNumber,
            'nextDuesAmount'          => $nextDuesAmount,
        ]);
    }

    /**
     * Downgrade a membership to a lower-tier plan.
     * SunLync: POST /slapi/clients/downgrademembership
     */
    public function downgradeMembership(
        string $membershipId,
        string $downgradeMembershipNumber,
        float  $nextDuesAmount
    ): SunLyncResponse {
        return $this->client->post('/clients/downgrademembership', [
            'membershipId'              => $membershipId,
            'downgradeMembershipNumber' => $downgradeMembershipNumber,
            'nextDuesAmount'            => $nextDuesAmount,
        ]);
    }

    /**
     * Unfreeze a paused membership.
     * SunLync: POST /slapi/clients/unfreezemembership
     *
     * @param  int  $incAffiliatedPackage  1 = also unfreeze affiliated package, 0 = this membership only
     */
    public function unfreezeMembership(
        string $clientNumber,
        string $membershipId,
        int    $incAffiliatedPackage
    ): SunLyncResponse {
        return $this->client->post('/clients/unfreezemembership', [
            'clientNumber'         => $clientNumber,
            'membershipId'         => $membershipId,
            'incAffiliatedPackage' => $incAffiliatedPackage,
        ]);
    }

    // -------------------------------------------------------------------------
    // Legacy
    // -------------------------------------------------------------------------

    /**
     * Legacy CIP membership info. Prefer getClientMemberships() for new code.
     * SunLync: GET /slapi/legacy/CIPClientMembershipInfo/{clientnumber}
     */
    public function getLegacyMembershipInfo(string $clientNumber): SunLyncResponse
    {
        return $this->client->get("/legacy/CIPClientMembershipInfo/{$clientNumber}");
    }
}
