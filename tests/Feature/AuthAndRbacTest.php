<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Auth\Models\UserPermissionOverride;
use App\Modules\Auth\Policies\AccessPolicy;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createUserWithRole(
        string $roleCode,
        string $scopeLevel,
        array $region = [],
        string $status = 'active',
    ): User {
        $user = User::factory()->create([
            'status' => $status,
            'locale' => 'tet',
            'password' => Hash::make('ValidPass123!'),
        ]);

        $role = Role::where('code', $roleCode)->firstOrFail();

        UserAssignment::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'scope_level' => $scopeLevel,
            'municipality_id' => $region['municipality_id'] ?? null,
            'posto_id' => $region['posto_id'] ?? null,
            'suco_id' => $region['suco_id'] ?? null,
            'aldeia_id' => $region['aldeia_id'] ?? null,
            'is_active' => true,
        ]);

        return $user;
    }

    public function test_login_logout_and_failed_attempts_are_handled_securely(): void
    {
        $user = $this->createUserWithRole('OPR', 'aldeia', [
            'municipality_id' => 1,
            'posto_id' => 1,
            'suco_id' => 1,
            'aldeia_id' => 10,
        ]);

        // Wrong password returns generic error
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'WrongPassword!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Valid login succeeds and redirects to dashboard
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        // Logout invalidates session
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_deactivated_session_is_rejected(): void
    {
        $inactive = $this->createUserWithRole('OPR', 'national', [], 'inactive');

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'ValidPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Active user logs in, then gets deactivated
        $active = $this->createUserWithRole('VER', 'suco', [
            'municipality_id' => 3,
            'posto_id' => null,
            'suco_id' => 59,
        ]);

        $this->actingAs($active)->get('/dashboard')->assertOk();

        $active->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($active)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $user = $this->createUserWithRole('AUD', 'national');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'BadPass999!',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt even with right password is throttled
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_reset_flow_does_not_leak_account_existence(): void
    {
        $user = $this->createUserWithRole('REG', 'municipality', ['municipality_id' => 7]);

        // Unknown email still gets generic status
        $this->post('/forgot-password', ['email' => 'nonexistent@example.tl'])
            ->assertSessionHas('status');

        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NewStrongPass99', $user->fresh()->password));
    }

    public function test_rbac_matrix_and_cross_region_scope_allow_and_deny(): void
    {
        $policy = app(AccessPolicy::class);

        $sys = $this->createUserWithRole('SYS', 'national');
        $nat = $this->createUserWithRole('NAT', 'national');
        $regDili = $this->createUserWithRole('REG', 'municipality', ['municipality_id' => 7]);
        $opr = $this->createUserWithRole('OPR', 'aldeia', [
            'municipality_id' => 7, 'posto_id' => 30, 'suco_id' => 100, 'aldeia_id' => 500,
        ]);
        // Ataúro case: posto_id = null
        $verAtauro = $this->createUserWithRole('VER', 'suco', [
            'municipality_id' => 3, 'posto_id' => null, 'suco_id' => 59,
        ]);
        $aud = $this->createUserWithRole('AUD', 'municipality', ['municipality_id' => 7]);
        $unassigned = User::factory()->create(['status' => 'active']);

        $diliTarget = ['municipality_id' => 7, 'posto_id' => 30, 'suco_id' => 100, 'aldeia_id' => 500];
        $baucauTarget = ['municipality_id' => 4, 'posto_id' => 10, 'suco_id' => 40, 'aldeia_id' => 200];
        $atauroTarget = ['municipality_id' => 3, 'posto_id' => null, 'suco_id' => 59, 'aldeia_id' => 280];

        // SYS: account admin allowed for others, denied for self, denied registry/reveal
        $this->assertTrue($policy->manageAccounts($sys, $opr));
        $this->assertFalse($policy->manageAccounts($sys, $sys));
        $this->assertTrue($policy->viewSystemAudit($sys));
        $this->assertFalse($policy->performScopedAction($sys, 'view_masked_citizens', $diliTarget));
        $this->assertFalse($policy->performScopedAction($sys, 'reveal_identity', $diliTarget));

        // NAT: national region master & aggregate allowed; reveal denied by default
        $this->assertTrue($policy->manageRegions($nat));
        $this->assertTrue($policy->performScopedAction($nat, 'export_aggregate', $baucauTarget));
        $this->assertFalse($policy->performScopedAction($nat, 'reveal_identity', $diliTarget));

        // REG: Dili allowed, Baucau denied
        $this->assertTrue($policy->performScopedAction($regDili, 'manage_households', $diliTarget));
        $this->assertFalse($policy->performScopedAction($regDili, 'manage_households', $baucauTarget));
        $this->assertFalse($policy->manageAccounts($regDili, $opr));

        // OPR: own aldeia draft allowed, verification & other aldeia denied
        $this->assertTrue($policy->performScopedAction($opr, 'create_citizen_draft', $diliTarget));
        $this->assertFalse($policy->performScopedAction($opr, 'create_citizen_draft', ['municipality_id' => 7, 'posto_id' => 30, 'suco_id' => 100, 'aldeia_id' => 501]));
        $this->assertFalse($policy->verifyCitizen($opr, $diliTarget, $regDili->id));

        // VER (Ataúro posto_id = null): allowed for Ataúro Suco 59, denied for own submission & other suco
        $this->assertTrue($policy->verifyCitizen($verAtauro, $atauroTarget, $opr->id));
        $this->assertFalse($policy->verifyCitizen($verAtauro, $atauroTarget, $verAtauro->id));
        $this->assertFalse($policy->verifyCitizen($verAtauro, ['municipality_id' => 3, 'posto_id' => null, 'suco_id' => 60, 'aldeia_id' => 284], $opr->id));

        // AUD: read-only aggregate & domain audit in scope, no mutations
        $this->assertTrue($policy->performScopedAction($aud, 'view_domain_audit', $diliTarget));
        $this->assertFalse($policy->performScopedAction($aud, 'create_citizen_draft', $diliTarget));
        $this->assertFalse($policy->performScopedAction($aud, 'view_domain_audit', $baucauTarget));

        // Unassigned user has zero permissions
        $this->assertFalse($policy->performScopedAction($unassigned, 'view_masked_citizens', $diliTarget));
    }

    public function test_explicit_permission_override_respects_scope_and_audit_scrubs_sensitive_keys(): void
    {
        $policy = app(AccessPolicy::class);
        $reg = $this->createUserWithRole('REG', 'municipality', ['municipality_id' => 7]);
        $revealPermission = Permission::where('code', 'reveal_identity')->firstOrFail();

        $diliTarget = ['municipality_id' => 7, 'posto_id' => 30, 'suco_id' => 100, 'aldeia_id' => 500];
        $baucauTarget = ['municipality_id' => 4, 'posto_id' => 10, 'suco_id' => 40, 'aldeia_id' => 200];

        $this->assertFalse($policy->performScopedAction($reg, 'reveal_identity', $diliTarget));

        UserPermissionOverride::create([
            'user_id' => $reg->id,
            'permission_id' => $revealPermission->id,
            'granted' => true,
            'reason' => 'Authorized registrar reveal test',
        ]);

        // Allowed inside Dili, still denied in Baucau
        $this->assertTrue($policy->performScopedAction($reg->fresh(), 'reveal_identity', $diliTarget));
        $this->assertFalse($policy->performScopedAction($reg->fresh(), 'reveal_identity', $baucauTarget));

        // AuditService scrubs forbidden keys
        $log = app(AuditService::class)->log('citizen.reveal', $reg, 'success', 'citizen', 42, 7, [
            'reason' => 'Identity check',
            'bi' => '1234567890',
            'password' => 'secret',
            'token' => 'abc',
        ]);

        $freshLog = AuditLog::findOrFail($log->id);
        $this->assertSame(['reason' => 'Identity check'], $freshLog->metadata);
    }
}
