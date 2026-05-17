<?php

namespace Tests\Feature\Api\V1\Memberships;

use App\Models\User;
use App\Services\SunLync\SunLyncMembershipService;
use App\Services\SunLync\SunLyncResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\Support\MembershipFaker;
use Tests\TestCase;

/**
 * Feature tests for the V1 Memberships API module.
 *
 * Coverage:
 *   — Authentication (401 on all endpoints when unauthenticated)
 *   — Success paths (2xx with correct JSON structure)
 *   — SunLync failure path (502)
 *   — Request validation (422 with error details)
 *   — Missing sun_lync_user_id guard (422 on client-scoped endpoints)
 *   — Empty / null response normalisation
 *   — Response-key flexibility (camelCase, PascalCase, alternate keys)
 *   — Draw-day parsing: flat strings, flat ints, objects, root array, dedup+sort
 *   — Membership field normalisation: empty string → null, numeric → float
 *
 * SunLyncMembershipService is always mocked — no real HTTP calls leave this process.
 */
class MembershipControllerTest extends TestCase
{
    use RefreshDatabase;
    use MembershipFaker;

    // ── shared constants ──────────────────────────────────────────────────────
    private const SUNLYNC_ID          = '0000000046';
    private const MEMBERSHIP_ID       = '0000000005';
    private const MEMBERSHIP_NUMBER   = '0000000002';
    private const UPGRADE_PLAN_NUMBER = '0000000004';
    private const STORE_CODE          = '0000000001';
    private const EMPLOYEE_NUMBER     = '0000000001';

    // ── user factories ────────────────────────────────────────────────────────

    private function linkedUser(): User
    {
        return User::factory()->create([
            'sun_lync_user_id' => self::SUNLYNC_ID,
            'agreed_terms'     => true,
        ]);
    }

    private function unlinkedUser(): User
    {
        return User::factory()->create([
            'sun_lync_user_id' => null,
            'agreed_terms'     => true,
        ]);
    }

    // ── service mock helper ───────────────────────────────────────────────────

    private function mockService(): MockInterface
    {
        return $this->mock(SunLyncMembershipService::class);
    }

    // =========================================================================
    // Authentication
    // =========================================================================

    /**
     * @dataProvider unauthenticatedEndpointsProvider
     */
    public function test_all_endpoints_return_401_when_unauthenticated(
        string $method,
        string $url
    ): void {
        $response = $this->json($method, $url);
        $response->assertStatus(401);
    }

    public static function unauthenticatedEndpointsProvider(): array
    {
        return [
            'GET client memberships' => ['GET',  '/api/v1/memberships/client'],
            'GET EFT plans'          => ['GET',  '/api/v1/memberships/plans/eft'],
            'GET Non-EFT plans'      => ['GET',  '/api/v1/memberships/plans/noneft'],
            'GET EFT deduct types'   => ['GET',  '/api/v1/memberships/eft-deduct-types'],
            'GET EFT draw days'      => ['GET',  '/api/v1/memberships/eft-draw-days'],
            'POST insert'            => ['POST', '/api/v1/memberships/insert'],
            'POST cancel'            => ['POST', '/api/v1/memberships/cancel'],
            'POST activate'          => ['POST', '/api/v1/memberships/activate'],
            'POST upgrade'           => ['POST', '/api/v1/memberships/upgrade'],
            'POST downgrade'         => ['POST', '/api/v1/memberships/downgrade'],
            'POST unfreeze'          => ['POST', '/api/v1/memberships/unfreeze'],
            'GET legacy'             => ['GET',  '/api/v1/memberships/legacy/0000000046'],
        ];
    }

    // =========================================================================
    // GET /api/v1/memberships/client
    // =========================================================================

    public function test_client_memberships_returns_200_with_normalized_membership_list(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->once()
            ->with(self::SUNLYNC_ID)
            ->andReturn($this->sunLyncOk($this->clientMembershipsPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertOk()
            ->assertJsonStructure([
                'success', 'message',
                'data' => [
                    'total',
                    'memberships' => [
                        '*' => [
                            'membership_id', 'membership_number', 'membership_name',
                            'status', 'start_date', 'end_date', 'next_dues_date',
                            'dues_amount', 'next_dues_amount', 'draw_day',
                            'store_code', 'employee_number', 'is_eft', 'is_active',
                        ],
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data'    => [
                    'total'       => 1,
                    'memberships' => [
                        [
                            'membership_id'     => '0000000005',
                            'membership_number' => '0000000002',
                            'membership_name'   => 'Gold Monthly EFT',
                            'status'            => 'Active',
                            'start_date'        => '2024-01-15',
                            'end_date'          => null,
                            'dues_amount'       => 49.99,
                            'is_eft'            => true,
                            'is_active'         => true,
                        ],
                    ],
                ],
            ]);
    }

    public function test_client_memberships_returns_empty_list_when_sunlync_returns_empty_array(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk(['memberships' => []]));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => ['memberships' => [], 'total' => 0],
            ]);
    }

    public function test_client_memberships_returns_empty_list_when_sunlync_returns_no_matching_key(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk(['unexpected_key' => 'value']));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertOk()
            ->assertJson(['data' => ['total' => 0, 'memberships' => []]]);
    }

    public function test_client_memberships_returns_422_when_user_has_no_sunlync_id(): void
    {
        // Service should NOT be called
        $this->mockService()->shouldNotReceive('getClientMemberships');

        Sanctum::actingAs($this->unlinkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_client_memberships_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertStatus(502)
            ->assertJson(['success' => false]);
    }

    public function test_client_memberships_normalizes_pascal_case_keys(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk($this->membershipPascalCasePayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'memberships' => [
                        [
                            'membership_id'     => '0000000010',
                            'membership_number' => '0000000004',
                            'membership_name'   => 'Platinum Monthly EFT',
                            'status'            => 'Frozen',
                            'is_eft'            => true,
                            'is_active'         => false,
                        ],
                    ],
                ],
            ]);
    }

    public function test_client_memberships_accepts_clientmemberships_response_key(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk($this->clientMembershipsAlternateKeyPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $response->assertOk()
            ->assertJson(['data' => ['total' => 1]]);
    }

    public function test_client_memberships_normalizes_empty_strings_to_null(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk($this->membershipWithEmptyStringsPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $membership = $response->json('data.memberships.0');

        $this->assertNull($membership['membership_name']);
        $this->assertNull($membership['start_date']);
        $this->assertNull($membership['end_date']);
        $this->assertNull($membership['employee_number']);
    }

    public function test_client_memberships_normalizes_dues_amount_to_float(): void
    {
        $this->mockService()
            ->shouldReceive('getClientMemberships')
            ->andReturn($this->sunLyncOk([
                'memberships' => [
                    array_merge(
                        $this->clientMembershipsPayload()['memberships'][0],
                        ['duesAmount' => '49.99']   // string from SunLync
                    ),
                ],
            ]));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/client');

        $amount = $response->json('data.memberships.0.dues_amount');
        $this->assertIsFloat($amount);
        $this->assertSame(49.99, $amount);
    }

    // =========================================================================
    // GET /api/v1/memberships/plans/eft
    // =========================================================================

    public function test_eft_plans_returns_200_with_plans_and_type_field(): void
    {
        $this->mockService()
            ->shouldReceive('getEftPlans')
            ->once()
            ->withNoArgs()
            ->andReturn($this->sunLyncOk($this->eftPlansPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/plans/eft');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'type', 'total',
                    'plans' => [
                        '*' => [
                            'membership_number', 'name', 'dues_amount',
                            'description', 'type', 'store_code', 'is_active',
                        ],
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data'    => [
                    'type'  => 'eft',
                    'total' => 2,
                    'plans' => [
                        ['membership_number' => '0000000002', 'name' => 'Gold Monthly EFT',     'dues_amount' => 49.99],
                        ['membership_number' => '0000000004', 'name' => 'Platinum Monthly EFT', 'dues_amount' => 69.99],
                    ],
                ],
            ]);
    }

    public function test_eft_plans_returns_empty_list_when_no_plans_returned(): void
    {
        $this->mockService()
            ->shouldReceive('getEftPlans')
            ->andReturn($this->sunLyncOk([]));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/plans/eft');

        $response->assertOk()
            ->assertJson(['data' => ['type' => 'eft', 'plans' => [], 'total' => 0]]);
    }

    public function test_eft_plans_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getEftPlans')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/plans/eft')->assertStatus(502);
    }

    // =========================================================================
    // GET /api/v1/memberships/plans/noneft
    // =========================================================================

    public function test_noneft_plans_returns_200_with_noneft_type_field(): void
    {
        $this->mockService()
            ->shouldReceive('getNonEftPlans')
            ->once()
            ->andReturn($this->sunLyncOk($this->nonEftPlansPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/plans/noneft');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'type'  => 'noneft',
                    'total' => 1,
                    'plans' => [
                        ['membership_number' => '0000000010', 'dues_amount' => 299.99],
                    ],
                ],
            ]);
    }

    public function test_noneft_plans_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getNonEftPlans')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/plans/noneft')->assertStatus(502);
    }

    // =========================================================================
    // GET /api/v1/memberships/eft-deduct-types
    // =========================================================================

    public function test_eft_deduct_types_returns_200_with_normalized_type_list(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDeductTypes')
            ->once()
            ->andReturn($this->sunLyncOk($this->eftDeductTypesPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/eft-deduct-types');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total',
                    'deduct_types' => ['*' => ['id', 'name', 'code']],
                ],
            ])
            ->assertJson([
                'data' => [
                    'total'        => 4,
                    'deduct_types' => [
                        ['id' => '1', 'name' => 'VISA'],
                        ['id' => '2', 'name' => 'Mastercard'],
                    ],
                ],
            ]);
    }

    public function test_eft_deduct_types_normalizes_deducttype_key_variants(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDeductTypes')
            ->andReturn($this->sunLyncOk($this->eftDeductTypesAlternateKeyPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/eft-deduct-types');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'total'        => 1,
                    'deduct_types' => [
                        ['id' => '1', 'name' => 'VISA', 'code' => 'V'],
                    ],
                ],
            ]);
    }

    public function test_eft_deduct_types_returns_empty_list_when_no_types(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDeductTypes')
            ->andReturn($this->sunLyncOk([]));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/eft-deduct-types');

        $response->assertOk()
            ->assertJson(['data' => ['deduct_types' => [], 'total' => 0]]);
    }

    public function test_eft_deduct_types_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDeductTypes')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/eft-deduct-types')->assertStatus(502);
    }

    // =========================================================================
    // GET /api/v1/memberships/eft-draw-days
    // =========================================================================

    public function test_eft_draw_days_returns_200_with_sorted_padded_days(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->once()
            ->andReturn($this->sunLyncOk($this->eftDrawDaysStringPayload()));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/eft-draw-days');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'draw_days' => ['01', '05', '10', '15', '20', '25'],
                    'total'     => 6,
                ],
            ]);
    }

    public function test_eft_draw_days_pads_integer_values_to_two_digits(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk($this->eftDrawDaysIntPayload()));

        Sanctum::actingAs($this->linkedUser());

        $days = $this->getJson('/api/v1/memberships/eft-draw-days')
            ->assertOk()
            ->json('data.draw_days');

        $this->assertContains('01', $days);
        $this->assertContains('05', $days);
        $this->assertContains('10', $days);
    }

    public function test_eft_draw_days_parses_object_array_with_day_key(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk($this->eftDrawDaysObjectPayload()));

        Sanctum::actingAs($this->linkedUser());

        $days = $this->getJson('/api/v1/memberships/eft-draw-days')
            ->assertOk()
            ->json('data.draw_days');

        $this->assertSame(['01', '05', '15'], $days);
    }

    public function test_eft_draw_days_parses_flat_root_numeric_array(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk($this->eftDrawDaysFlatRootPayload()));

        Sanctum::actingAs($this->linkedUser());

        $days = $this->getJson('/api/v1/memberships/eft-draw-days')
            ->assertOk()
            ->json('data.draw_days');

        $this->assertContains('01', $days);
        $this->assertContains('25', $days);
    }

    public function test_eft_draw_days_deduplicates_repeated_values(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk(['drawDays' => ['01', '01', '05', '05', '15']]));

        Sanctum::actingAs($this->linkedUser());

        $days = $this->getJson('/api/v1/memberships/eft-draw-days')
            ->assertOk()
            ->json('data.draw_days');

        $this->assertSame(['01', '05', '15'], $days);
    }

    public function test_eft_draw_days_sorts_unsorted_input(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk(['drawDays' => ['25', '01', '10', '05']]));

        Sanctum::actingAs($this->linkedUser());

        $days = $this->getJson('/api/v1/memberships/eft-draw-days')
            ->assertOk()
            ->json('data.draw_days');

        $this->assertSame(['01', '05', '10', '25'], $days);
    }

    public function test_eft_draw_days_returns_empty_list_when_no_data(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncOk([]));

        Sanctum::actingAs($this->linkedUser());

        $response = $this->getJson('/api/v1/memberships/eft-draw-days');

        $response->assertOk()
            ->assertJson(['data' => ['draw_days' => [], 'total' => 0]]);
    }

    public function test_eft_draw_days_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getEftDrawDays')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/eft-draw-days')->assertStatus(502);
    }

    // =========================================================================
    // POST /api/v1/memberships/insert
    // =========================================================================

    public function test_insert_returns_201_with_required_fields_only(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(201)
        ->assertJson(['success' => true, 'message' => 'Membership assigned successfully']);
    }

    public function test_insert_uses_config_defaults_for_storecode_and_employee_number(): void
    {
        config([
            'sunlync.default_storecode' => '9999999999',
            'sunlync.default_empno'     => '8888888888',
        ]);

        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->withArgs(function ($clientNum, $memNum, $store, $emp, $day) {
                return $store === '9999999999' && $emp === '8888888888';
            })
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(201);
    }

    public function test_insert_uses_provided_storecode_and_employee_number_over_defaults(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->withArgs(function ($clientNum, $memNum, $store, $emp, $day) {
                return $store === '0000000002' && $emp === '0000000003';
            })
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
            'storecode'         => '0000000002',
            'employee_number'   => '0000000003',
        ])
        ->assertStatus(201);
    }

    public function test_insert_uses_draw_day_01_as_default(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->withArgs(fn ($c, $m, $s, $e, $day) => $day === '01')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(201);
    }

    public function test_insert_passes_provided_draw_day_to_service(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->withArgs(fn ($c, $m, $s, $e, $day) => $day === '15')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
            'draw_day'          => '15',
        ])
        ->assertStatus(201);
    }

    public function test_insert_passes_authenticated_user_sunlync_id_as_client_number(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->once()
            ->withArgs(fn ($clientNum) => $clientNum === self::SUNLYNC_ID)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(201);
    }

    public function test_insert_returns_422_when_membership_number_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('insertMembership');

        Sanctum::actingAs($this->linkedUser());

        $response = $this->postJson('/api/v1/memberships/insert', []);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['errors' => ['membership_number']]);
    }

    public function test_insert_returns_422_when_draw_day_format_is_invalid(): void
    {
        $this->mockService()->shouldNotReceive('insertMembership');

        Sanctum::actingAs($this->linkedUser());

        $response = $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
            'draw_day'          => '1',   // should be "01"
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['draw_day']]);
    }

    public function test_insert_accepts_two_digit_draw_day_values(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        foreach (['01', '05', '10', '15', '20', '25', '28'] as $day) {
            $this->postJson('/api/v1/memberships/insert', [
                'membership_number' => self::MEMBERSHIP_NUMBER,
                'draw_day'          => $day,
            ])
            ->assertStatus(201);
        }
    }

    public function test_insert_returns_422_when_user_has_no_sunlync_id(): void
    {
        $this->mockService()->shouldNotReceive('insertMembership');

        Sanctum::actingAs($this->unlinkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false]);
    }

    public function test_insert_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ])
        ->assertStatus(502)
        ->assertJson(['success' => false]);
    }

    public function test_insert_returns_null_data_when_sunlync_returns_empty_array(): void
    {
        $this->mockService()
            ->shouldReceive('insertMembership')
            ->andReturn($this->sunLyncOk([]));  // empty data → null

        Sanctum::actingAs($this->linkedUser());

        $response = $this->postJson('/api/v1/memberships/insert', [
            'membership_number' => self::MEMBERSHIP_NUMBER,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data', null);
    }

    // =========================================================================
    // POST /api/v1/memberships/cancel
    // =========================================================================

    public function test_cancel_returns_200_on_success(): void
    {
        $this->mockService()
            ->shouldReceive('cancelMembership')
            ->once()
            ->with(self::MEMBERSHIP_ID)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/cancel', [
            'membership_id' => self::MEMBERSHIP_ID,
        ])
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Membership cancelled successfully']);
    }

    public function test_cancel_returns_422_when_membership_id_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('cancelMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/cancel', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['membership_id']]);
    }

    public function test_cancel_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('cancelMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/cancel', ['membership_id' => self::MEMBERSHIP_ID])
            ->assertStatus(502);
    }

    public function test_cancel_does_not_require_sunlync_id_on_user(): void
    {
        // cancelMembership uses membershipId, not clientNumber — unlinked user is fine
        $this->mockService()
            ->shouldReceive('cancelMembership')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->unlinkedUser());

        $this->postJson('/api/v1/memberships/cancel', ['membership_id' => self::MEMBERSHIP_ID])
            ->assertOk();
    }

    // =========================================================================
    // POST /api/v1/memberships/activate
    // =========================================================================

    public function test_activate_returns_200_and_passes_sunlync_id_as_client_number(): void
    {
        $this->mockService()
            ->shouldReceive('activateMembership')
            ->once()
            ->with(self::SUNLYNC_ID, self::MEMBERSHIP_ID)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/activate', [
            'membership_id' => self::MEMBERSHIP_ID,
        ])
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Membership activated successfully']);
    }

    public function test_activate_returns_422_when_membership_id_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('activateMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/activate', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['membership_id']]);
    }

    public function test_activate_returns_422_when_user_has_no_sunlync_id(): void
    {
        $this->mockService()->shouldNotReceive('activateMembership');

        Sanctum::actingAs($this->unlinkedUser());

        $this->postJson('/api/v1/memberships/activate', ['membership_id' => self::MEMBERSHIP_ID])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_activate_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('activateMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/activate', ['membership_id' => self::MEMBERSHIP_ID])
            ->assertStatus(502);
    }

    // =========================================================================
    // POST /api/v1/memberships/upgrade
    // =========================================================================

    public function test_upgrade_returns_200_with_all_required_fields(): void
    {
        $this->mockService()
            ->shouldReceive('upgradeMembership')
            ->once()
            ->with(self::MEMBERSHIP_ID, self::UPGRADE_PLAN_NUMBER, 69.99)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => 69.99,
        ])
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Membership upgraded successfully']);
    }

    public function test_upgrade_returns_422_when_membership_id_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('upgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => 69.99,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['membership_id']]);
    }

    public function test_upgrade_returns_422_when_upgrade_membership_number_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('upgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'    => self::MEMBERSHIP_ID,
            'next_dues_amount' => 69.99,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['upgrade_membership_number']]);
    }

    public function test_upgrade_returns_422_when_next_dues_amount_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('upgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['next_dues_amount']]);
    }

    public function test_upgrade_returns_422_when_next_dues_amount_is_negative(): void
    {
        $this->mockService()->shouldNotReceive('upgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => -1,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['next_dues_amount']]);
    }

    public function test_upgrade_accepts_zero_dues_amount(): void
    {
        $this->mockService()
            ->shouldReceive('upgradeMembership')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => 0,
        ])
        ->assertOk();
    }

    public function test_upgrade_returns_422_when_next_dues_amount_is_non_numeric(): void
    {
        $this->mockService()->shouldNotReceive('upgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => 'sixty-nine',
        ])
        ->assertStatus(422);
    }

    public function test_upgrade_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('upgradeMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/upgrade', [
            'membership_id'             => self::MEMBERSHIP_ID,
            'upgrade_membership_number' => self::UPGRADE_PLAN_NUMBER,
            'next_dues_amount'          => 69.99,
        ])
        ->assertStatus(502);
    }

    // =========================================================================
    // POST /api/v1/memberships/downgrade
    // =========================================================================

    public function test_downgrade_returns_200_with_all_required_fields(): void
    {
        $this->mockService()
            ->shouldReceive('downgradeMembership')
            ->once()
            ->with(self::MEMBERSHIP_ID, self::MEMBERSHIP_NUMBER, 29.99)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/downgrade', [
            'membership_id'               => self::MEMBERSHIP_ID,
            'downgrade_membership_number' => self::MEMBERSHIP_NUMBER,
            'next_dues_amount'            => 29.99,
        ])
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Membership downgraded successfully']);
    }

    public function test_downgrade_returns_422_when_downgrade_membership_number_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('downgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/downgrade', [
            'membership_id'    => self::MEMBERSHIP_ID,
            'next_dues_amount' => 29.99,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['downgrade_membership_number']]);
    }

    public function test_downgrade_returns_422_when_next_dues_amount_is_negative(): void
    {
        $this->mockService()->shouldNotReceive('downgradeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/downgrade', [
            'membership_id'               => self::MEMBERSHIP_ID,
            'downgrade_membership_number' => self::MEMBERSHIP_NUMBER,
            'next_dues_amount'            => -5.00,
        ])
        ->assertStatus(422);
    }

    public function test_downgrade_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('downgradeMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/downgrade', [
            'membership_id'               => self::MEMBERSHIP_ID,
            'downgrade_membership_number' => self::MEMBERSHIP_NUMBER,
            'next_dues_amount'            => 29.99,
        ])
        ->assertStatus(502);
    }

    // =========================================================================
    // POST /api/v1/memberships/unfreeze
    // =========================================================================

    public function test_unfreeze_returns_200_with_inc_0(): void
    {
        $this->mockService()
            ->shouldReceive('unfreezeMembership')
            ->once()
            ->with(self::SUNLYNC_ID, self::MEMBERSHIP_ID, 0)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'membership_id'          => self::MEMBERSHIP_ID,
            'inc_affiliated_package' => 0,
        ])
        ->assertOk()
        ->assertJson(['success' => true, 'message' => 'Membership unfrozen successfully']);
    }

    public function test_unfreeze_returns_200_with_inc_1(): void
    {
        $this->mockService()
            ->shouldReceive('unfreezeMembership')
            ->once()
            ->with(self::SUNLYNC_ID, self::MEMBERSHIP_ID, 1)
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'membership_id'          => self::MEMBERSHIP_ID,
            'inc_affiliated_package' => 1,
        ])
        ->assertOk();
    }

    public function test_unfreeze_returns_422_when_membership_id_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('unfreezeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'inc_affiliated_package' => 0,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['membership_id']]);
    }

    public function test_unfreeze_returns_422_when_inc_affiliated_package_is_missing(): void
    {
        $this->mockService()->shouldNotReceive('unfreezeMembership');

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'membership_id' => self::MEMBERSHIP_ID,
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors' => ['inc_affiliated_package']]);
    }

    public function test_unfreeze_returns_422_when_inc_affiliated_package_is_invalid_value(): void
    {
        $this->mockService()->shouldNotReceive('unfreezeMembership');

        Sanctum::actingAs($this->linkedUser());

        foreach ([2, -1, 'yes', 'true'] as $badValue) {
            $this->postJson('/api/v1/memberships/unfreeze', [
                'membership_id'          => self::MEMBERSHIP_ID,
                'inc_affiliated_package' => $badValue,
            ])
            ->assertStatus(422);
        }
    }

    public function test_unfreeze_returns_422_when_user_has_no_sunlync_id(): void
    {
        $this->mockService()->shouldNotReceive('unfreezeMembership');

        Sanctum::actingAs($this->unlinkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'membership_id'          => self::MEMBERSHIP_ID,
            'inc_affiliated_package' => 0,
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false]);
    }

    public function test_unfreeze_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('unfreezeMembership')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->postJson('/api/v1/memberships/unfreeze', [
            'membership_id'          => self::MEMBERSHIP_ID,
            'inc_affiliated_package' => 1,
        ])
        ->assertStatus(502);
    }

    // =========================================================================
    // GET /api/v1/memberships/legacy/{clientnumber}
    // =========================================================================

    public function test_legacy_info_returns_200_with_sunlync_data(): void
    {
        $payload = ['CIPResult' => 'raw_data'];

        $this->mockService()
            ->shouldReceive('getLegacyMembershipInfo')
            ->once()
            ->with('0000000004')
            ->andReturn($this->sunLyncOk($payload));

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/legacy/0000000004')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Legacy membership info fetched successfully',
                'data'    => $payload,
            ]);
    }

    public function test_legacy_info_returns_null_data_when_sunlync_returns_empty(): void
    {
        $this->mockService()
            ->shouldReceive('getLegacyMembershipInfo')
            ->andReturn($this->sunLyncOk([]));

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/legacy/0000000004')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_legacy_info_returns_502_when_sunlync_fails(): void
    {
        $this->mockService()
            ->shouldReceive('getLegacyMembershipInfo')
            ->andReturn($this->sunLyncFail());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/legacy/0000000004')
            ->assertStatus(502)
            ->assertJson(['success' => false]);
    }

    public function test_legacy_info_passes_path_clientnumber_to_service(): void
    {
        $this->mockService()
            ->shouldReceive('getLegacyMembershipInfo')
            ->once()
            ->with('0000000099')
            ->andReturn($this->sunLyncOk());

        Sanctum::actingAs($this->linkedUser());

        $this->getJson('/api/v1/memberships/legacy/0000000099')->assertOk();
    }

    // =========================================================================
    // Response envelope consistency
    // =========================================================================

    public function test_all_success_responses_share_the_same_envelope_structure(): void
    {
        $svc = $this->mockService();
        $ok  = $this->sunLyncOk();
        $svc->shouldReceive('getClientMemberships')->andReturn($this->sunLyncOk($this->clientMembershipsPayload()));
        $svc->shouldReceive('getEftPlans')->andReturn($ok);
        $svc->shouldReceive('getNonEftPlans')->andReturn($ok);
        $svc->shouldReceive('getEftDeductTypes')->andReturn($ok);
        $svc->shouldReceive('getEftDrawDays')->andReturn($ok);

        Sanctum::actingAs($this->linkedUser());

        $urls = [
            '/api/v1/memberships/client',
            '/api/v1/memberships/plans/eft',
            '/api/v1/memberships/plans/noneft',
            '/api/v1/memberships/eft-deduct-types',
            '/api/v1/memberships/eft-draw-days',
        ];

        foreach ($urls as $url) {
            $this->getJson($url)
                ->assertOk()
                ->assertJsonStructure(['success', 'message', 'data'])
                ->assertJsonPath('success', true);
        }
    }

    public function test_all_502_responses_share_the_same_error_envelope(): void
    {
        $svc = $this->mockService();
        $fail = $this->sunLyncFail();
        $svc->shouldReceive('getClientMemberships')->andReturn($fail);
        $svc->shouldReceive('getEftPlans')->andReturn($fail);
        $svc->shouldReceive('getNonEftPlans')->andReturn($fail);
        $svc->shouldReceive('getEftDeductTypes')->andReturn($fail);
        $svc->shouldReceive('getEftDrawDays')->andReturn($fail);

        Sanctum::actingAs($this->linkedUser());

        foreach ([
            '/api/v1/memberships/client',
            '/api/v1/memberships/plans/eft',
            '/api/v1/memberships/plans/noneft',
            '/api/v1/memberships/eft-deduct-types',
            '/api/v1/memberships/eft-draw-days',
        ] as $url) {
            $this->getJson($url)
                ->assertStatus(502)
                ->assertJsonStructure(['success', 'message'])
                ->assertJsonPath('success', false);
        }
    }

    public function test_all_422_validation_responses_include_errors_field(): void
    {
        $this->mockService()->shouldNotReceive('insertMembership', 'cancelMembership', 'upgradeMembership', 'downgradeMembership', 'unfreezeMembership');

        Sanctum::actingAs($this->linkedUser());

        $badRequests = [
            ['POST', '/api/v1/memberships/insert',    []],
            ['POST', '/api/v1/memberships/cancel',    []],
            ['POST', '/api/v1/memberships/activate',  []],
            ['POST', '/api/v1/memberships/upgrade',   []],
            ['POST', '/api/v1/memberships/downgrade', []],
            ['POST', '/api/v1/memberships/unfreeze',  []],
        ];

        foreach ($badRequests as [$method, $url, $body]) {
            $this->json($method, $url, $body)
                ->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Validation failed')
                ->assertJsonStructure(['errors']);
        }
    }
}
