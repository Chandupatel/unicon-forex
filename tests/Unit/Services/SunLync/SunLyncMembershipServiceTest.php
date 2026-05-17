<?php

namespace Tests\Unit\Services\SunLync;

use App\Services\SunLync\SunLyncClient;
use App\Services\SunLync\SunLyncMembershipService;
use App\Services\SunLync\SunLyncResponse;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Tests\Support\MembershipFaker;

/**
 * Unit tests for SunLyncMembershipService.
 *
 * Each test verifies that the service:
 *   — calls the correct SunLync HTTP method (get / post)
 *   — targets the correct endpoint path
 *   — passes exactly the right parameters to SunLyncClient
 *   — returns the SunLyncResponse object as-is (no transformation)
 *
 * SunLyncClient is mocked — no real HTTP calls are made.
 */
class SunLyncMembershipServiceTest extends TestCase
{
    use MembershipFaker;

    private MockInterface $client;
    private SunLyncMembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client  = Mockery::mock(SunLyncClient::class);
        $this->service = new SunLyncMembershipService($this->client);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // =========================================================================
    // getClientMemberships
    // =========================================================================

    public function test_get_client_memberships_calls_get_with_correct_path_and_query(): void
    {
        $expected = $this->sunLyncOk(['memberships' => []]);

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/clients/clientmemberships', ['clientnumber' => '0000000046'])
            ->andReturn($expected);

        $result = $this->service->getClientMemberships('0000000046');

        $this->assertSame($expected, $result);
    }

    public function test_get_client_memberships_returns_failure_response_unchanged(): void
    {
        $failure = $this->sunLyncFail('timeout', 0);

        $this->client
            ->shouldReceive('get')
            ->andReturn($failure);

        $result = $this->service->getClientMemberships('0000000046');

        $this->assertFalse($result->success);
        $this->assertSame('timeout', $result->error);
    }

    // =========================================================================
    // getEftPlans
    // =========================================================================

    public function test_get_eft_plans_calls_get_with_correct_path(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/memberships/eft')
            ->andReturn($expected);

        $result = $this->service->getEftPlans();

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // getNonEftPlans
    // =========================================================================

    public function test_get_noneft_plans_calls_get_with_correct_path(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/memberships/noneft')
            ->andReturn($expected);

        $result = $this->service->getNonEftPlans();

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // getEftDeductTypes
    // =========================================================================

    public function test_get_eft_deduct_types_calls_get_with_correct_path(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/memberships/eftdeducttypes')
            ->andReturn($expected);

        $result = $this->service->getEftDeductTypes();

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // getEftDrawDays
    // =========================================================================

    public function test_get_eft_draw_days_calls_get_with_correct_path(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/memberships/eftdrawdays')
            ->andReturn($expected);

        $result = $this->service->getEftDrawDays();

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // insertMembership
    // =========================================================================

    public function test_insert_membership_calls_post_with_correct_path_and_payload(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/insertmembership', [
                'clientNumber'     => '0000000046',
                'membershipNumber' => '0000000002',
                'storecode'        => '0000000001',
                'employeeNumber'   => '0000000001',
                'drawDay'          => '01',
            ])
            ->andReturn($expected);

        $result = $this->service->insertMembership(
            '0000000046',
            '0000000002',
            '0000000001',
            '0000000001',
            '01'
        );

        $this->assertSame($expected, $result);
    }

    public function test_insert_membership_passes_draw_day_exactly_as_given(): void
    {
        $capturedPayload = [];

        $this->client
            ->shouldReceive('post')
            ->once()
            ->withArgs(function ($path, $payload) use (&$capturedPayload) {
                $capturedPayload = $payload;
                return true;
            })
            ->andReturn($this->sunLyncOk());

        $this->service->insertMembership(
            '0000000046', '0000000002', '0000000001', '0000000001', '15'
        );

        $this->assertSame('15', $capturedPayload['drawDay'] ?? null);
    }

    // =========================================================================
    // cancelMembership
    // =========================================================================

    public function test_cancel_membership_calls_post_with_correct_path_and_payload(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/cancelmembership', ['membershipId' => '0000000005'])
            ->andReturn($expected);

        $result = $this->service->cancelMembership('0000000005');

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // activateMembership
    // =========================================================================

    public function test_activate_membership_calls_post_with_correct_path_and_payload(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/activatemembership', [
                'clientNumber' => '0000000046',
                'membershipId' => '0000000005',
            ])
            ->andReturn($expected);

        $result = $this->service->activateMembership('0000000046', '0000000005');

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // upgradeMembership
    // =========================================================================

    public function test_upgrade_membership_calls_post_with_correct_path_and_payload(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/upgrademembership', [
                'membershipId'            => '0000000024',
                'upgradeMembershipNumber' => '0000000004',
                'nextDuesAmount'          => 69.99,
            ])
            ->andReturn($expected);

        $result = $this->service->upgradeMembership('0000000024', '0000000004', 69.99);

        $this->assertSame($expected, $result);
    }

    public function test_upgrade_membership_sends_float_dues_amount(): void
    {
        $capturedPayload = [];

        $this->client
            ->shouldReceive('post')
            ->once()
            ->withArgs(function ($path, $payload) use (&$capturedPayload) {
                $capturedPayload = $payload;
                return true;
            })
            ->andReturn($this->sunLyncOk());

        $this->service->upgradeMembership('0000000024', '0000000004', 0.0);

        $this->assertSame(0.0, $capturedPayload['nextDuesAmount'] ?? null);
        $this->assertIsFloat($capturedPayload['nextDuesAmount']);
    }

    // =========================================================================
    // downgradeMembership
    // =========================================================================

    public function test_downgrade_membership_calls_post_with_correct_path_and_payload(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/downgrademembership', [
                'membershipId'              => '0000000024',
                'downgradeMembershipNumber' => '0000000002',
                'nextDuesAmount'            => 29.99,
            ])
            ->andReturn($expected);

        $result = $this->service->downgradeMembership('0000000024', '0000000002', 29.99);

        $this->assertSame($expected, $result);
    }

    // =========================================================================
    // unfreezeMembership
    // =========================================================================

    public function test_unfreeze_membership_calls_post_with_inc_0(): void
    {
        $expected = $this->sunLyncOk();

        $this->client
            ->shouldReceive('post')
            ->once()
            ->with('/clients/unfreezemembership', [
                'clientNumber'         => '0000000046',
                'membershipId'         => '0000000005',
                'incAffiliatedPackage' => 0,
            ])
            ->andReturn($expected);

        $result = $this->service->unfreezeMembership('0000000046', '0000000005', 0);

        $this->assertSame($expected, $result);
    }

    public function test_unfreeze_membership_calls_post_with_inc_1(): void
    {
        $capturedPayload = [];

        $this->client
            ->shouldReceive('post')
            ->once()
            ->withArgs(function ($path, $payload) use (&$capturedPayload) {
                $capturedPayload = $payload;
                return true;
            })
            ->andReturn($this->sunLyncOk());

        $this->service->unfreezeMembership('0000000046', '0000000005', 1);

        $this->assertSame(1, $capturedPayload['incAffiliatedPackage'] ?? null);
    }

    // =========================================================================
    // getLegacyMembershipInfo
    // =========================================================================

    public function test_get_legacy_membership_info_calls_get_with_client_number_in_path(): void
    {
        $expected = $this->sunLyncOk(['CIPResult' => 'data']);

        $this->client
            ->shouldReceive('get')
            ->once()
            ->with('/legacy/CIPClientMembershipInfo/0000000004')
            ->andReturn($expected);

        $result = $this->service->getLegacyMembershipInfo('0000000004');

        $this->assertSame($expected, $result);
    }

    public function test_get_legacy_membership_info_embeds_client_number_correctly(): void
    {
        $clientNumber  = '0000000099';
        $capturedPath  = '';

        $this->client
            ->shouldReceive('get')
            ->once()
            ->withArgs(function ($path) use (&$capturedPath) {
                $capturedPath = $path;
                return true;
            })
            ->andReturn($this->sunLyncOk());

        $this->service->getLegacyMembershipInfo($clientNumber);

        $this->assertSame("/legacy/CIPClientMembershipInfo/{$clientNumber}", $capturedPath);
    }

    // =========================================================================
    // Return type contract
    // =========================================================================

    public function test_all_methods_return_a_sunlync_response_instance(): void
    {
        $response = $this->sunLyncOk();

        $this->client->shouldReceive('get')->andReturn($response);
        $this->client->shouldReceive('post')->andReturn($response);

        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getClientMemberships('x'));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getEftPlans());
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getNonEftPlans());
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getEftDeductTypes());
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getEftDrawDays());
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->insertMembership('x','x','x','x','x'));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->cancelMembership('x'));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->activateMembership('x','x'));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->upgradeMembership('x','x',0.0));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->downgradeMembership('x','x',0.0));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->unfreezeMembership('x','x',0));
        $this->assertInstanceOf(SunLyncResponse::class, $this->service->getLegacyMembershipInfo('x'));
    }

    public function test_failed_response_has_failed_method_returning_true(): void
    {
        $failure = $this->sunLyncFail();

        $this->client->shouldReceive('get')->andReturn($failure);

        $result = $this->service->getEftPlans();

        $this->assertTrue($result->failed());
        $this->assertFalse($result->success);
    }
}
