<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\Suco;
use App\Modules\Regions\Services\RegionHierarchyService;
use App\Modules\Reports\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_region_candidate_seeder_and_dummy_population_integrity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(14, Municipality::count());
        $this->assertSame(69, Posto::count());
        $this->assertSame(472, Suco::count());
        $this->assertSame(2250, Aldeia::count());

        // Ataúro has 5 sucos with posto_id = null
        $atauro = Municipality::where('name_source', 'Ataúro')->firstOrFail();
        $this->assertSame(5, Suco::where('municipality_id', $atauro->id)->whereNull('posto_id')->count());

        // Printed ordinal 354 duplicated in source is preserved cleanly
        $this->assertSame(2, Suco::where('printed_ordinal', 354)->count());

        // VESSORU under UATULARI
        $vessoru = Suco::with('posto')->where('name_source', 'VESSORU')->firstOrFail();
        $this->assertSame('UATULARI', $vessoru->posto?->name_source);

        // Alias search works for Remexio -> REMIXIO and Lequidoe -> LIQUIDOE
        $regions = app(RegionHierarchyService::class);
        $this->assertTrue($regions->searchSucos('Remexio')->isNotEmpty());
        $this->assertTrue($regions->searchSucos('Lequidoe')->isNotEmpty());

        // Scoped dashboard summary matches seeded dummy citizens
        $nat = User::where('email', 'national@DadosComunidade.test')->firstOrFail();
        $regDili = User::where('email', 'registrar@DadosComunidade.test')->firstOrFail();
        $reports = app(ReportService::class);

        $natSummary = $reports->dashboardSummary($nat);
        $diliSummary = $reports->dashboardSummary($regDili);

        $this->assertSame(2, $natSummary['total_active']);
        $this->assertSame(1, $diliSummary['total_active']);
        $this->assertSame(2, Citizen::count());
    }
}
