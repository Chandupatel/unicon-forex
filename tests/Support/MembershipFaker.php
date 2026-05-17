<?php

namespace Tests\Support;

use App\Services\SunLync\SunLyncResponse;

/**
 * Reusable SunLync response fixtures for Membership tests.
 *
 * Use this trait in both Feature and Unit test classes to share
 * consistent fake data without duplicating response structures.
 */
trait MembershipFaker
{
    // -------------------------------------------------------------------------
    // Response builders
    // -------------------------------------------------------------------------

    protected function sunLyncOk(array $data = []): SunLyncResponse
    {
        return new SunLyncResponse(true, 200, $data, null);
    }

    protected function sunLyncFail(string $error = 'Connection refused', int $status = 0): SunLyncResponse
    {
        return new SunLyncResponse(false, $status, [], $error);
    }

    protected function sunLyncServerError(): SunLyncResponse
    {
        return new SunLyncResponse(false, 500, ['error' => 'Internal Server Error'], 'SunLync 500');
    }

    // -------------------------------------------------------------------------
    // Sample SunLync response payloads
    // -------------------------------------------------------------------------

    /** Typical GET /slapi/clients/clientmemberships response. */
    protected function clientMembershipsPayload(): array
    {
        return [
            'memberships' => [
                [
                    'membershipId'     => '0000000005',
                    'membershipNumber' => '0000000002',
                    'membershipName'   => 'Gold Monthly EFT',
                    'status'           => 'Active',
                    'startDate'        => '2024-01-15',
                    'endDate'          => null,
                    'nextDuesDate'     => '2025-06-01',
                    'duesAmount'       => 49.99,
                    'nextDuesAmount'   => 49.99,
                    'drawDay'          => '01',
                    'storeCode'        => '0000000001',
                    'employeeNumber'   => '0000000001',
                    'isEFT'            => true,
                    'isActive'         => true,
                ],
            ],
        ];
    }

    /** Membership record with PascalCase keys (alternate SunLync format). */
    protected function membershipPascalCasePayload(): array
    {
        return [
            'memberships' => [
                [
                    'MembershipId'     => '0000000010',
                    'MembershipNumber' => '0000000004',
                    'MembershipName'   => 'Platinum Monthly EFT',
                    'Status'           => 'Frozen',
                    'StartDate'        => '2023-06-01',
                    'EndDate'          => '2024-06-01',
                    'NextDuesDate'     => null,
                    'DuesAmount'       => 69.99,
                    'NextDuesAmount'   => 69.99,
                    'DrawDay'          => '15',
                    'StoreCode'        => '0000000001',
                    'EmployeeNumber'   => '0000000002',
                    'IsEFT'            => true,
                    'IsActive'         => false,
                ],
            ],
        ];
    }

    /** Membership record using 'clientMemberships' key. */
    protected function clientMembershipsAlternateKeyPayload(): array
    {
        return ['clientMemberships' => $this->clientMembershipsPayload()['memberships']];
    }

    /** Membership with empty-string fields that should normalise to null. */
    protected function membershipWithEmptyStringsPayload(): array
    {
        return [
            'memberships' => [
                [
                    'membershipId'     => '0000000006',
                    'membershipNumber' => '0000000003',
                    'membershipName'   => '',
                    'status'           => 'Active',
                    'startDate'        => '',
                    'endDate'          => '',
                    'nextDuesDate'     => '',
                    'duesAmount'       => 29.99,
                    'nextDuesAmount'   => 29.99,
                    'drawDay'          => '01',
                    'storeCode'        => '0000000001',
                    'employeeNumber'   => '',
                    'isEFT'            => false,
                    'isActive'         => true,
                ],
            ],
        ];
    }

    /** Typical GET /slapi/memberships/eft response. */
    protected function eftPlansPayload(): array
    {
        return [
            'memberships' => [
                [
                    'membershipNumber' => '0000000002',
                    'membershipName'   => 'Gold Monthly EFT',
                    'duesAmount'       => 49.99,
                    'description'      => null,
                    'type'             => 'EFT',
                    'storeCode'        => '0000000001',
                    'isActive'         => true,
                ],
                [
                    'membershipNumber' => '0000000004',
                    'membershipName'   => 'Platinum Monthly EFT',
                    'duesAmount'       => 69.99,
                    'description'      => null,
                    'type'             => 'EFT',
                    'storeCode'        => '0000000001',
                    'isActive'         => true,
                ],
            ],
        ];
    }

    /** Typical GET /slapi/memberships/noneft response. */
    protected function nonEftPlansPayload(): array
    {
        return [
            'memberships' => [
                [
                    'membershipNumber' => '0000000010',
                    'membershipName'   => 'Silver Annual Non-EFT',
                    'duesAmount'       => 299.99,
                    'description'      => null,
                    'type'             => 'Non-EFT',
                    'storeCode'        => '0000000001',
                    'isActive'         => true,
                ],
            ],
        ];
    }

    /** GET /slapi/memberships/eftdeducttypes — object array format. */
    protected function eftDeductTypesPayload(): array
    {
        return [
            'deductTypes' => [
                ['id' => '1', 'name' => 'VISA',             'code' => null],
                ['id' => '2', 'name' => 'Mastercard',       'code' => null],
                ['id' => '3', 'name' => 'Personal Checking','code' => null],
                ['id' => '4', 'name' => 'Business Checking','code' => null],
            ],
        ];
    }

    /** GET /slapi/memberships/eftdeducttypes — alternative 'deductType' key format. */
    protected function eftDeductTypesAlternateKeyPayload(): array
    {
        return [
            'deductTypes' => [
                ['deductTypeId' => '1', 'deductType' => 'VISA', 'typeCode' => 'V'],
            ],
        ];
    }

    /** GET /slapi/memberships/eftdrawdays — flat string array. */
    protected function eftDrawDaysStringPayload(): array
    {
        return ['drawDays' => ['1', '5', '10', '15', '20', '25']];
    }

    /** GET /slapi/memberships/eftdrawdays — flat integer array. */
    protected function eftDrawDaysIntPayload(): array
    {
        return ['drawDays' => [1, 5, 10, 15, 20, 25]];
    }

    /** GET /slapi/memberships/eftdrawdays — object array format. */
    protected function eftDrawDaysObjectPayload(): array
    {
        return [
            'drawDays' => [
                ['day' => '1'],
                ['day' => '5'],
                ['day' => '15'],
            ],
        ];
    }

    /** GET /slapi/memberships/eftdrawdays — flat numeric array at root. */
    protected function eftDrawDaysFlatRootPayload(): array
    {
        return [1, 5, 10, 15, 20, 25];
    }
}
