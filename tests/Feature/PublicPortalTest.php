<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_citizen_can_submit_atauro_registration_without_login_and_officer_can_verify(): void
    {
        $this->seed(RbacSeeder::class);

        $version = RegionVersion::create([
            'version_code' => '2026.07.24-ret3-candidate',
            'source_title' => 'DM 31/2026',
            'is_active' => true,
        ]);

        $atauro = Municipality::create([
            'region_version_id' => $version->id,
            'name_source' => 'Ataúro',
            'kind' => 'administrative_authority',
            'is_active' => true,
        ]);
        $beloi = Suco::create([
            'municipality_id' => $atauro->id,
            'posto_id' => null,
            'name_source' => 'BELOI',
            'is_active' => true,
        ]);
        $adara = Aldeia::create([
            'suco_id' => $beloi->id,
            'name_source' => 'ADARA',
            'is_active' => true,
        ]);

        // Public cascade endpoints work without auth
        $this->getJson("/regions/{$atauro->id}/postos")->assertOk()->assertJson(['postos' => []]);
        $this->getJson("/regions/{$atauro->id}/sucos")->assertOk()->assertJsonCount(1, 'sucos');
        $this->getJson("/regions/sucos/{$beloi->id}/aldeias")->assertOk()->assertJsonCount(1, 'aldeias');

        // Public user submits registration
        $response = $this->post('/register', [
            'legal_name' => 'Public Citizen Ataúro',
            'dob' => '1994-06-20',
            'gender' => 'F',
            'bi_number' => 'TL-PUB-1234',
            'municipality_id' => $atauro->id,
            'posto_id' => null,
            'suco_id' => $beloi->id,
            'aldeia_id' => $adara->id,
            'create_household' => '1',
        ]);

        $response->assertRedirect('/register/receipt');
        $citizen = Citizen::firstOrFail();

        $this->assertSame('public_portal', $citizen->submission_source);
        $this->assertNull($citizen->submitted_by);
        $this->assertSame('submitted', $citizen->review_status);
        $this->assertSame('*******1234', $citizen->bi_masked);

        $this->get('/register/receipt')
            ->assertOk()
            ->assertSee($citizen->internal_code)
            ->assertDontSee('TL-PUB-1234');

        // Public user still cannot access protected admin/registry routes
        $this->get('/citizens')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');

        // Authorized VER officer in Ataúro can verify the public submission
        $ver = User::factory()->create(['status' => 'active']);
        $verRole = Role::where('code', 'VER')->firstOrFail();
        UserAssignment::create([
            'user_id' => $ver->id,
            'role_id' => $verRole->id,
            'scope_level' => 'suco',
            'municipality_id' => $atauro->id,
            'posto_id' => null,
            'suco_id' => $beloi->id,
            'is_active' => true,
        ]);

        $this->actingAs($ver)->post(route('verification.decide', $citizen), [
            'decision' => 'approve',
            'lock_version' => $citizen->lock_version,
        ])->assertRedirect();

        $this->assertSame('verified', $citizen->fresh()->review_status);
    }
}
