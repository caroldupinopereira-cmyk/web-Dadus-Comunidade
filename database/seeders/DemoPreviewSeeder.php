<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\RegionVersion;
use App\Modules\Regions\Models\Suco;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoPreviewSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        $version = RegionVersion::firstOrCreate(
            ['version_code' => '2026.07.24-ret3-candidate'],
            ['source_title' => 'DM 31/2026 Ret 3/2026 (Dummy Preview)', 'is_active' => true]
        );

        $dili = Municipality::firstOrCreate(
            ['region_version_id' => $version->id, 'name_source' => 'Díli'],
            ['kind' => 'municipality', 'source_annex' => 7, 'is_active' => true]
        );
        $veraCruz = Posto::firstOrCreate(
            ['municipality_id' => $dili->id, 'name_source' => 'VERA CRUZ'],
            ['source_page' => 33, 'is_active' => true]
        );
        $colmera = Suco::firstOrCreate(
            ['municipality_id' => $dili->id, 'posto_id' => $veraCruz->id, 'name_source' => 'COLMERA'],
            ['printed_ordinal' => 120, 'is_active' => true]
        );
        $raiNaran = Aldeia::firstOrCreate(
            ['suco_id' => $colmera->id, 'name_source' => 'RAI NARAN'],
            ['printed_ordinal' => 600, 'is_active' => true]
        );

        $atauro = Municipality::firstOrCreate(
            ['region_version_id' => $version->id, 'name_source' => 'Ataúro'],
            ['kind' => 'administrative_authority', 'source_annex' => 3, 'is_active' => true]
        );
        $beloi = Suco::firstOrCreate(
            ['municipality_id' => $atauro->id, 'posto_id' => null, 'name_source' => 'BELOI'],
            ['printed_ordinal' => 59, 'is_active' => true]
        );
        Aldeia::firstOrCreate(
            ['suco_id' => $beloi->id, 'name_source' => 'ADARA'],
            ['printed_ordinal' => 280, 'is_active' => true]
        );

        $regRole = Role::where('code', 'REG')->firstOrFail();
        $sysRole = Role::where('code', 'SYS')->firstOrFail();

        $registrar = User::firstOrCreate(
            ['email' => 'registrar@DadosComunidade.test'],
            [
                'name' => 'Demo Registrar Díli',
                'password' => Hash::make('DemoPass123!'),
                'status' => 'active',
                'locale' => 'tet',
            ]
        );

        UserAssignment::firstOrCreate(
            ['user_id' => $registrar->id, 'is_active' => true],
            [
                'role_id' => $regRole->id,
                'scope_level' => 'municipality',
                'municipality_id' => $dili->id,
            ]
        );

        $sysAdmin = User::firstOrCreate(
            ['email' => 'sysadmin@DadosComunidade.test'],
            [
                'name' => 'Demo System Admin',
                'password' => Hash::make('DemoPass123!'),
                'status' => 'active',
                'locale' => 'tet',
            ]
        );

        UserAssignment::firstOrCreate(
            ['user_id' => $sysAdmin->id, 'is_active' => true],
            [
                'role_id' => $sysRole->id,
                'scope_level' => 'national',
            ]
        );

        if (\App\Modules\Citizens\Models\Citizen::count() === 0) {
            $citizenSvc = app(CitizenService::class);
            $citizenSvc->register([
                'legal_name' => 'Dummy Sidadaun 01',
                'dob' => '1991-03-15',
                'gender' => 'F',
                'bi_number' => 'DUMMY-0001234',
                'municipality_id' => $dili->id,
                'posto_id' => $veraCruz->id,
                'suco_id' => $colmera->id,
                'aldeia_id' => $raiNaran->id,
                'create_household' => true,
            ], $registrar);

            $citizenSvc->register([
                'legal_name' => 'Dummy Sidadaun 02',
                'dob' => '1988-11-22',
                'gender' => 'M',
                'bi_number' => 'DUMMY-0005678',
                'municipality_id' => $dili->id,
                'posto_id' => $veraCruz->id,
                'suco_id' => $colmera->id,
                'aldeia_id' => $raiNaran->id,
            ], $registrar);
        }
    }
}
