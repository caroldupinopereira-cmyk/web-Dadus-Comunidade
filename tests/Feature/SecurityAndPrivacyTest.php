<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Auth\Models\UserPermissionOverride;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Households\Models\Household;
use App\Modules\Offline\Services\OfflineSyncService;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityAndPrivacyTest extends TestCase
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
            'is_active' => true,
        ]);
        $this->aldeiaDili = Aldeia::create([
            'suco_id' => $this->colmera->id,
            'name_source' => 'RAI NARAN',
            'is_active' => true,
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
            'is_active' => true,
        ]);
        $this->adara = Aldeia::create([
            'suco_id' => $this->beloi->id,
            'name_source' => 'ADARA',
            'is_active' => true,
        ]);
    }

    private function makeUser(string $roleCode, string $scopeLevel, ?Municipality $mun = null): User
    {
        $user = User::factory()->create(['status' => 'active', 'locale' => 'tet']);
        $role = Role::where('code', $roleCode)->firstOrFail();

        UserAssignment::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'scope_level' => $scopeLevel,
            'municipality_id' => $mun?->id,
            'is_active' => true,
        ]);

        return $user;
    }

    public function test_unauthenticated_requests_to_protected_routes_are_redirected_to_login(): void
    {
        foreach (['/dashboard', '/citizens', '/citizens/create', '/households', '/regions', '/verification', '/reports', '/users', '/audit', '/settings', '/offline'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_csrf_middleware_is_attached_to_mutating_web_routes(): void
    {
        $route = Route::getRoutes()->getByName('citizens.store');
        $this->assertNotNull($route);
        $this->assertContains('web', $route->middleware());
        $this->assertTrue(class_exists(ValidateCsrfToken::class));
    }

    public function test_cross_region_idor_and_role_isolation_are_enforced(): void
    {
        $nat = $this->makeUser('NAT', 'national');
        $regDili = $this->makeUser('REG', 'municipality', $this->dili);
        $oprDili = $this->makeUser('OPR', 'municipality', $this->dili);
        $sys = $this->makeUser('SYS', 'national');
        $aud = $this->makeUser('AUD', 'national');

        $atauroCitizen = app(CitizenService::class)->register([
            'legal_name' => 'Ataúro Resident',
            'dob' => '1993-08-12',
            'bi_number' => 'TL-ATAURO-9988',
            'municipality_id' => $this->atauro->id,
            'posto_id' => null,
            'suco_id' => $this->beloi->id,
            'aldeia_id' => $this->adara->id,
            'create_household' => true,
        ], $nat);

        $atauroHousehold = Household::firstOrFail();

        // Cross-region IDOR attempts by Díli REG & OPR must all return 403
        $this->actingAs($oprDili)->get(route('citizens.show', $atauroCitizen))->assertForbidden();
        $this->actingAs($oprDili)->put(route('citizens.update', $atauroCitizen), [
            'legal_name' => 'Tampered',
            'dob' => '1993-08-12',
            'lock_version' => 1,
        ])->assertForbidden();
        $this->actingAs($regDili)->post(route('citizens.archive', $atauroCitizen), ['reason' => 'Unauthorized'])->assertForbidden();
        $this->actingAs($regDili)->postJson(route('citizens.reveal', $atauroCitizen), ['reason' => 'Unauthorized'])->assertForbidden();
        $this->actingAs($regDili)->post(route('households.members.assign', $atauroHousehold), [
            'citizen_id' => $atauroCitizen->id,
            'role_in_household' => 'other',
        ])->assertForbidden();

        // SYS is blocked from domain registry & reports
        $this->actingAs($sys)->get('/citizens')->assertForbidden();
        $this->actingAs($sys)->get('/households')->assertForbidden();
        $this->actingAs($sys)->get('/verification')->assertForbidden();
        $this->actingAs($sys)->get('/reports')->assertForbidden();
        $this->actingAs($sys)->post(route('users.toggle-status', $sys))->assertForbidden();

        // AUD is strictly read-only
        $this->actingAs($aud)->post('/citizens', [])->assertForbidden();
        $this->actingAs($aud)->post('/households', [])->assertForbidden();
        $this->actingAs($aud)->post('/users', [])->assertForbidden();
    }

    public function test_expired_or_revoked_offline_device_and_out_of_scope_sync_are_rejected(): void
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
        $device = $offlineSvc->provisionDevice($opr->fresh(), 'dev-sec-01', 'Tablet-Sec', false);

        // Out-of-scope Ataúro operation from Díli OPR is rejected
        $outOfScope = $offlineSvc->syncOperation($opr->fresh(), $device, [
            'client_operation_id' => (string) Str::uuid(),
            'region_version' => '2026.07.24-ret3-candidate',
            'payload' => [
                'legal_name' => 'Out of Scope',
                'dob' => '1990-01-01',
                'municipality_id' => $this->atauro->id,
                'posto_id' => null,
                'suco_id' => $this->beloi->id,
                'aldeia_id' => $this->adara->id,
            ],
        ]);
        $this->assertSame('rejected', $outOfScope['status']);
        $this->assertSame('OUT_OF_CURRENT_SCOPE', $outOfScope['reason']);

        // Expired device is rejected
        $device->update(['offline_expires_at' => now()->subMinute()]);
        $expired = $offlineSvc->syncOperation($opr->fresh(), $device->fresh(), [
            'client_operation_id' => (string) Str::uuid(),
            'region_version' => '2026.07.24-ret3-candidate',
            'payload' => [
                'legal_name' => 'Expired Device',
                'dob' => '1990-01-01',
                'municipality_id' => $this->dili->id,
                'posto_id' => $this->veraCruz->id,
                'suco_id' => $this->colmera->id,
                'aldeia_id' => $this->aldeiaDili->id,
            ],
        ]);
        $this->assertSame('rejected', $expired['status']);
        $this->assertSame('UNAUTHORIZED_OR_EXPIRED', $expired['reason']);
        $this->assertSame(0, Citizen::count());
    }
}
