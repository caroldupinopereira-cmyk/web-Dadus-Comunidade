<?php

namespace App\Modules\Households\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Auth\Services\ScopeQueryService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Households\Models\Household;
use App\Modules\Households\Services\HouseholdService;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Services\RegionHierarchyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HouseholdController extends Controller
{
    public function __construct(
        private readonly HouseholdService $households,
        private readonly ScopeQueryService $scopeQuery,
        private readonly AccessPolicy $policy,
        private readonly RegionHierarchyService $regions,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('manage_households'), 403);

        $query = Household::with(['municipality', 'posto', 'suco', 'aldeia', 'head'])
            ->withCount('activeMemberships');

        $this->scopeQuery->applyRegionScope($query, $user);

        return view('households.index', [
            'households' => $query->latest('id')->paginate(20),
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('manage_households'), 403);

        $data = $request->validate([
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'posto_id' => ['nullable', 'integer', 'exists:postos,id'],
            'suco_id' => ['required', 'integer', 'exists:sucos,id'],
            'aldeia_id' => ['required', 'integer', 'exists:aldeias,id'],
        ]);

        $region = [
            'municipality_id' => (int) $data['municipality_id'],
            'posto_id' => isset($data['posto_id']) && $data['posto_id'] !== '' ? (int) $data['posto_id'] : null,
            'suco_id' => (int) $data['suco_id'],
            'aldeia_id' => (int) $data['aldeia_id'],
        ];

        abort_unless($this->policy->performScopedAction($user, 'manage_households', $region), 403);
        $chain = $this->regions->validateChain($region['municipality_id'], $region['posto_id'], $region['suco_id'], $region['aldeia_id']);
        abort_unless($chain['valid'], 422, (string) $chain['error']);

        $household = $this->households->createHousehold($region, $user);

        return redirect()->route('households.index')->with('status', 'Household created: '.$household->household_code);
    }

    public function assignMember(Request $request, Household $household): RedirectResponse
    {
        $user = $request->user();
        $region = [
            'municipality_id' => $household->municipality_id,
            'posto_id' => $household->posto_id,
            'suco_id' => $household->suco_id,
            'aldeia_id' => $household->aldeia_id,
        ];
        abort_unless($this->policy->performScopedAction($user, 'manage_households', $region), 403);

        $data = $request->validate([
            'citizen_id' => ['required', 'integer', 'exists:citizens,id'],
            'role_in_household' => ['required', 'string', 'in:head,spouse,child,other'],
            'replacement_head_id' => ['nullable', 'integer', 'exists:citizens,id'],
        ]);

        $citizen = Citizen::findOrFail((int) $data['citizen_id']);
        abort_unless($this->policy->performScopedAction($user, 'manage_households', $citizen->regionArray()), 403);

        $this->households->addOrTransferMember(
            $household,
            $citizen,
            $data['role_in_household'],
            $user,
            $data['replacement_head_id'] ? (int) $data['replacement_head_id'] : null
        );

        return back()->with('status', 'Household membership updated.');
    }
}
