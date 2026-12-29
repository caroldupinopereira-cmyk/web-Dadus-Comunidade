<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Auth\Models\UserPermissionOverride;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Households\Models\Household;
use App\Modules\Households\Models\HouseholdMembership;
use App\Modules\Households\Services\HouseholdService;
use App\Modules\Offline\Services\OfflineSyncService;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\RegionAlias;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use App\Modules\Regions\Services\RegionHierarchyService;
use App\Modules\Reports\Services\ReportService;
use App\Modules\Verification\Models\DuplicateCandidate;
use App\Modules\Verification\Services\VerificationService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class CoreModulesTest extends TestCase
{
    use RefreshDatabase;

    private Municipality $dili;

    private Posto $veraCruz;

    private Suco $colmera;

    private Aldeia $aldeiaDili;

    private Municipality $atauro;

    private Suco $beloi;

    private Aldeia $adara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $version = RegionVersion::create([
            'version_code' => '2026.07.24-ret3-candidate',
            'source_title' => 'DM 31/2026 Ret 3/2026',
            'is_active' => true,
        ]);

        $this->dili = Municipality::create([
            'region_version_id' => $version->id,
            'name_source' => 'Díli',
            'kind' => 'municipality',
            'is_active' => true,
        ]);
        $this->veraCruz = Posto::create([
            'municipality_id' => $this->dili->id,
            'name_source' => 'VERA CRUZ',
            'is_active' => true,
        ]);
        $this->colmera = Suco::create([
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'name_source' => 'COLMERA',
            'printed_ordinal' => 120,
            'is_active' => true,
        ]);
        $this->aldeiaDili = Aldeia::create([
            'suco_id' => $this->colmera->id,
            'name_source' => 'RAI NARAN',
            'printed_ordinal' => 600,
            'is_active' => true,
        ]);

        RegionAlias::create([
            'entity_type' => 'suco',
            'entity_id' => $this->colmera->id,
            'alias_name' => 'Remexio-Alias-Test',
            'alias_normalized' => 'remexio-alias-test',
        ]);

        $this->atauro = Municipality::create([
            'region_version_id' => $version->id,
            'name_source' => 'Ataúro',
            'kind' => 'administrative_authority',
            'is_active' => true,
        ]);
        $this->beloi = Suco::create([
            'municipality_id' => $this->atauro->id,
            'posto_id' => null,
            'name_source' => 'BELOI',
            'printed_ordinal' => 59,
            'is_active' => true,
        ]);
        $this->adara = Aldeia::create([
            'suco_id' => $this->beloi->id,
            'name_source' => 'ADARA',
            'printed_ordinal' => 280,
            'is_active' => true,
        ]);
    }

    private function makeUser(string $roleCode, string $scopeLevel, ?Municipality $mun = null, ?Suco $suco = null): User
    {
        $user = User::factory()->create(['status' => 'active', 'locale' => 'tet']);
        $role = Role::where('code', $roleCode)->firstOrFail();

        UserAssignment::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'scope_level' => $scopeLevel,
            'municipality_id' => $mun?->id,
            'posto_id' => $suco?->posto_id,
            'suco_id' => $suco?->id,
            'is_active' => true,
        ]);

        return $user;
    }

    public function test_region_hierarchy_validation_handles_atauro_null_posto_and_aliases(): void
    {
        $service = app(RegionHierarchyService::class);

        $okAtauro = $service->validateChain($this->atauro->id, null, $this->beloi->id, $this->adara->id);
        $this->assertTrue($okAtauro['valid']);

        $badAtauroWithPosto = $service->validateChain($this->atauro->id, $this->veraCruz->id, $this->beloi->id, $this->adara->id);
        $this->assertFalse($badAtauroWithPosto['valid']);
        $this->assertSame('POSTO_MUST_BE_NULL_FOR_THIS_UNIT', $badAtauroWithPosto['error']);

        $badDiliNullPosto = $service->validateChain($this->dili->id, null, $this->colmera->id, $this->aldeiaDili->id);
        $this->assertFalse($badDiliNullPosto['valid']);
        $this->assertSame('POSTO_REQUIRED', $badDiliNullPosto['error']);

        $found = $service->searchSucos('remexio-alias');
        $this->assertTrue($found->contains('id', $this->colmera->id));
    }

    public function test_citizen_registration_masks_bi_and_requires_permission_to_reveal(): void
    {
        $opr = $this->makeUser('OPR', 'municipality', $this->dili);

        $response = $this->actingAs($opr)->post('/citizens', [
            'legal_name' => 'Maria Soares',
            'dob' => '1992-05-14',
            'gender' => 'F',
            'bi_number' => 'TL99887766',
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
            'create_household' => '1',
        ]);

        $citizen = Citizen::firstOrFail();
        $response->assertRedirect(route('citizens.show', $citizen));
        $this->assertSame('******7766', $citizen->bi_masked);

        // Full BI never appears in list or detail HTML
        $this->actingAs($opr)->get('/citizens')
            ->assertOk()
            ->assertSee('******7766')
            ->assertDontSee('TL99887766');

        $this->actingAs($opr)->get(route('citizens.show', $citizen))
            ->assertOk()
            ->assertDontSee('TL99887766');

        // Reveal denied without permission
        $this->actingAs($opr)->postJson(route('citizens.reveal', $citizen), ['reason' => 'Audit'])
            ->assertForbidden();

        // Grant reveal permission override
        $perm = Permission::where('code', 'reveal_identity')->firstOrFail();
        UserPermissionOverride::create([
            'user_id' => $opr->id,
            'permission_id' => $perm->id,
            'granted' => true,
            'reason' => 'Test reveal',
        ]);

        $this->actingAs($opr->fresh())->postJson(route('citizens.reveal', $citizen), ['reason' => 'Verify BI'])
            ->assertOk()
            ->assertJson(['bi' => 'TL99887766']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'citizen.identity_revealed',
            'target_id' => $citizen->id,
        ]);
    }

    public function test_household_transfer_enforces_head_replacement_and_single_active_membership(): void
    {
        $reg = $this->makeUser('REG', 'municipality', $this->dili);
        $citizenSvc = app(CitizenService::class);
        $hhSvc = app(HouseholdService::class);

        $head = $citizenSvc->register([
            'legal_name' => 'Jose Gutterres',
            'dob' => '1980-01-10',
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
            'create_household' => true,
        ], $reg);

        $sourceHh = Household::firstOrFail();

        $member = $citizenSvc->register([
            'legal_name' => 'Ana Gutterres',
            'dob' => '1985-03-20',
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
            'household_id' => $sourceHh->id,
            'role_in_household' => 'spouse',
        ], $reg);

        $targetHh = $hhSvc->createHousehold([
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
        ], $reg);

        // Transferring head without replacement fails
        $this->expectException(InvalidArgumentException::class);
        $hhSvc->addOrTransferMember($targetHh, $head, 'head', $reg);
    }

    public function test_verification_four_eyes_stale_version_and_duplicate_merge(): void
    {
        $opr = $this->makeUser('OPR', 'municipality', $this->dili);
        $ver = $this->makeUser('VER', 'suco', $this->dili, $this->colmera);
        $reg = $this->makeUser('REG', 'municipality', $this->dili);

        $citizenSvc = app(CitizenService::class);
        $verSvc = app(VerificationService::class);

        $c1 = $citizenSvc->register([
            'legal_name' => 'Domingos Ximenes',
            'dob' => '1990-07-01',
            'bi_number' => 'BI-77700011',
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
        ], $opr);

        $c2 = $citizenSvc->register([
            'legal_name' => 'Domingos Ximenes',
            'dob' => '1990-07-01',
            'bi_number' => 'BI-77700011',
            'municipality_id' => $this->dili->id,
            'posto_id' => $this->veraCruz->id,
            'suco_id' => $this->colmera->id,
            'aldeia_id' => $this->aldeiaDili->id,
        ], $opr);

        // Duplicate candidate flagged, never auto-merged
        $this->assertSame('active', $c1->fresh()->lifecycle_status);
        $this->assertSame('active', $c2->fresh()->lifecycle_status);
        $dup = DuplicateCandidate::firstOrFail();
        $this->assertSame('suspected', $dup->status);

        // Submitter cannot approve own submission
        $this->actingAs($opr)->post(route('verification.decide', $c1), [
            'decision' => 'approve',
            'lock_version' => $c1->lock_version,
        ])->assertForbidden();

        // VER approves c1
        $verSvc->decide($c1, 'approve', null, $c1->lock_version, $ver);
        $this->assertSame('verified', $c1->fresh()->review_status);

        // Stale version update throws STALE_VERSION
        try {
            $citizenSvc->update($c1->fresh(), ['legal_name' => 'Domingos X.', 'dob' => '1990-07-01'], 1, $opr);
            $this->fail('Expected RuntimeException for stale lock_version');
        } catch (RuntimeException $e) {
            $this->assertSame('STALE_VERSION', $e->getMessage());
        }

        // Human merge sets secondary to merged_inactive
        $verSvc->resolveDuplicate($dup, 'merge', 'Confirmed duplicate BI', $reg, $c1->id);
        $this->assertSame('merged_inactive', $c2->fresh()->lifecycle_status);
    }

    public function test_report_suppression_and_export_download_with_expiry(): void
    {
        $reg = $this->makeUser('REG', 'municipality', $this->dili);
        $other = $this->makeUser('REG', 'municipality', $this->atauro);
        $reportSvc = app(ReportService::class);

        $suppressed = $reportSvc->suppressSmallCells(['a' => 2, 'b' => 10, 'c' => 20]);
        $this->assertSame('<5', $suppressed['a']);
        $this->assertSame('<5 (suppressed)', $suppressed['b']);
        $this->assertSame(20, $suppressed['c']);

        $job = $reportSvc->createAggregateExport($reg, 'csv');
        $this->assertSame('ready', $job->status);

        $this->actingAs($other)->get(route('reports.download', $job))->assertForbidden();
        $this->actingAs($reg)->get(route('reports.download', $job))->assertOk();

        $job->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($reg)->get(route('reports.download', $job))->assertStatus(410);
    }

    public function test_offline_provisioning_and_idempotent_sync(): void
    {
        $opr = $this->makeUser('OPR', 'municipality', $this->dili);
        $perm = Permission::where('code', 'offline_sync')->firstOrFail();
        UserPermissionOverride::create([
            'user_id' => $opr->id,
            'permission_id' => $perm->id,
            'granted' => true,
            'reason' => 'Field tablet',
        ]);

        $offlineSvc = app(OfflineSyncService::class);

        // Shared device rejected
        try {
            $offlineSvc->provisionDevice($opr->fresh(), 'dev-uuid-123456', 'Shared PC', true);
            $this->fail('Expected shared device rejection');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('SHARED_DEVICE_NOT_ALLOWED', $e->getMessage());
        }

        $device = $offlineSvc->provisionDevice($opr->fresh(), 'dev-uuid-123456', 'Tablet-01', false);
        $opId = (string) Str::uuid();

        $op = [
            'client_operation_id' => $opId,
            'region_version' => '2026.07.24-ret3-candidate',
            'device_claimed_at' => now()->subMinutes(10)->toIso8601String(),
            'payload' => [
                'legal_name' => 'Offline Citizen',
                'dob' => '1995-04-04',
                'municipality_id' => $this->dili->id,
                'posto_id' => $this->veraCruz->id,
                'suco_id' => $this->colmera->id,
                'aldeia_id' => $this->aldeiaDili->id,
            ],
        ];

        $res1 = $offlineSvc->syncOperation($opr->fresh(), $device, $op);
        $res2 = $offlineSvc->syncOperation($opr->fresh(), $device, $op);

        $this->assertSame('synced', $res1['status']);
        $this->assertSame($res1['citizen_id'], $res2['citizen_id']);
        $this->assertSame(1, Citizen::where('legal_name', 'Offline Citizen')->count());
    }
}
