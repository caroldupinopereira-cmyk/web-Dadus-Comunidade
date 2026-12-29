<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Suco;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyPopulationSeeder extends Seeder
{
    public function run(): void
    {
        $dili = Municipality::where('name_source', 'Díli')->firstOrFail();
        $atauro = Municipality::where('name_source', 'Ataúro')->firstOrFail();

        $diliSuco = Suco::where('municipality_id', $dili->id)->firstOrFail();
        $diliAldeia = Aldeia::where('suco_id', $diliSuco->id)->firstOrFail();

        $atauroSuco = Suco::where('municipality_id', $atauro->id)->whereNull('posto_id')->firstOrFail();
        $atauroAldeia = Aldeia::where('suco_id', $atauroSuco->id)->firstOrFail();

        $accounts = [
            ['email' => 'sysadmin@dadoscomunidade.test', 'name' => 'Dummy SYS Admin', 'role' => 'SYS', 'scope' => 'national', 'mun' => null, 'suco' => null],
            ['email' => 'national@dadoscomunidade.test', 'name' => 'Dummy NAT Admin', 'role' => 'NAT', 'scope' => 'national', 'mun' => null, 'suco' => null],
            ['email' => 'registrar@dadoscomunidade.test', 'name' => 'Dummy REG Díli', 'role' => 'REG', 'scope' => 'municipality', 'mun' => $dili->id, 'suco' => null],
            ['email' => 'operator@dadoscomunidade.test', 'name' => 'Dummy OPR Díli', 'role' => 'OPR', 'scope' => 'suco', 'mun' => $dili->id, 'suco' => $diliSuco],
            ['email' => 'verifikator@dadoscomunidade.test', 'name' => 'Dummy VER Ataúro', 'role' => 'VER', 'scope' => 'suco', 'mun' => $atauro->id, 'suco' => $atauroSuco],
            ['email' => 'auditor@dadoscomunidade.test', 'name' => 'Dummy AUD Nasional', 'role' => 'AUD', 'scope' => 'national', 'mun' => null, 'suco' => null],
        ];

        $users = [];
        foreach ($accounts as $acc) {
            $user = User::firstOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'password' => Hash::make('DemoPass123!'),
                    'status' => 'active',
                    'locale' => 'tet',
                ]
            );

            $role = Role::where('code', $acc['role'])->firstOrFail();
            UserAssignment::firstOrCreate(
                ['user_id' => $user->id, 'is_active' => true],
                [
                    'role_id' => $role->id,
                    'scope_level' => $acc['scope'],
                    'municipality_id' => $acc['mun'],
                    'posto_id' => $acc['suco']?->posto_id,
                    'suco_id' => $acc['suco']?->id,
                ]
            );

            $users[$acc['role']] = $user;
        }

        if (Citizen::count() === 0) {
            $citizenSvc = app(CitizenService::class);

            $citizenSvc->register([
                'legal_name' => 'Dummy Sidadaun Díli 01',
                'dob' => '1991-03-15',
                'gender' => 'F',
                'bi_number' => 'DUMMY-0001234',
                'municipality_id' => $dili->id,
                'posto_id' => $diliSuco->posto_id,
                'suco_id' => $diliSuco->id,
                'aldeia_id' => $diliAldeia->id,
                'create_household' => true,
            ], $users['REG']);

            $citizenSvc->register([
                'legal_name' => 'Dummy Sidadaun Ataúro 01',
                'dob' => '1986-09-02',
                'gender' => 'M',
                'bi_number' => 'DUMMY-0009988',
                'municipality_id' => $atauro->id,
                'posto_id' => null,
                'suco_id' => $atauroSuco->id,
                'aldeia_id' => $atauroAldeia->id,
                'create_household' => true,
            ], $users['NAT']);
        }
    }
}
