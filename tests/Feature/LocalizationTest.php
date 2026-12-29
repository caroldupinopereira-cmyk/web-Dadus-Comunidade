<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_three_locales_have_identical_ui_and_auth_keys(): void
    {
        foreach (['ui', 'auth'] as $group) {
            $tet = array_keys(require lang_path("tet/{$group}.php"));
            $pt = array_keys(require lang_path("pt/{$group}.php"));
            $en = array_keys(require lang_path("en/{$group}.php"));

            sort($tet);
            sort($pt);
            sort($en);

            $this->assertSame($tet, $pt, "Key mismatch between tet and pt in {$group}.php");
            $this->assertSame($tet, $en, "Key mismatch between tet and en in {$group}.php");
        }
    }

    public function test_locale_switching_renders_tet_pt_and_en_without_raw_keys(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'locale' => 'tet']);
        $role = Role::where('code', 'NAT')->firstOrFail();
        UserAssignment::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'scope_level' => 'national',
            'is_active' => true,
        ]);

        // Default Tetum
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Painél Kontrolu')
            ->assertDontSee('ui.');

        // Switch to Português
        $this->actingAs($user)->post('/locale', ['locale' => 'pt']);
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Painel Administrativo')
            ->assertDontSee('ui.');

        // Switch to English
        $this->actingAs($user)->post('/locale', ['locale' => 'en']);
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Active Citizens')
            ->assertDontSee('ui.');
    }
}
