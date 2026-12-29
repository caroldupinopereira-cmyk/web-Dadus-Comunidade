<?php

namespace App\Modules\Citizens\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Auth\Services\ScopeQueryService;
use App\Modules\Citizens\Http\Requests\StoreCitizenRequest;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Households\Models\Household;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Services\RegionHierarchyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CitizenController extends Controller
{
    public function __construct(
        private readonly CitizenService $citizens,
        private readonly ScopeQueryService $scopeQuery,
        private readonly AccessPolicy $policy,
        private readonly RegionHierarchyService $regions,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('view_masked_citizens'), 403);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('review_status', '');
        $municipalityId = $request->query('municipality_id') ? (int) $request->query('municipality_id') : null;

        $query = Citizen::with(['municipality', 'posto', 'suco', 'aldeia'])
            ->where('lifecycle_status', 'active');

        $this->scopeQuery->applyRegionScope($query, $user);

        if ($search !== '') {
            $normalized = $this->regions->normalize($search);
            $query->where(function ($q) use ($normalized, $search) {
                $q->where('legal_name_normalized', 'like', '%'.$normalized.'%')
                    ->orWhere('internal_code', 'like', '%'.$search.'%');
            });
        }

        if ($status !== '') {
            $query->where('review_status', $status);
        }

        if ($municipalityId !== null) {
            $query->where('municipality_id', $municipalityId);
        }

        return view('citizens.index', [
            'citizens' => $query->latest('id')->paginate(20)->withQueryString(),
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
            'search' => $search,
            'status' => $status,
            'municipalityId' => $municipalityId,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('create_citizen_draft'), 403);

        $householdsQuery = Household::where('status', 'active');
        $this->scopeQuery->applyRegionScope($householdsQuery, $user);

        return view('citizens.create', [
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
            'households' => $householdsQuery->orderBy('household_code')->limit(100)->get(),
        ]);
    }

    public function store(StoreCitizenRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $targetRegion = [
            'municipality_id' => (int) $data['municipality_id'],
            'posto_id' => isset($data['posto_id']) && $data['posto_id'] !== '' ? (int) $data['posto_id'] : null,
            'suco_id' => (int) $data['suco_id'],
            'aldeia_id' => (int) $data['aldeia_id'],
        ];

        abort_unless($this->policy->performScopedAction($user, 'create_citizen_draft', $targetRegion), 403);

        $citizen = $this->citizens->register($data, $user);

        return redirect()
            ->route('citizens.show', $citizen)
            ->with('status', 'Citizen record submitted ('.$citizen->internal_code.').');
    }

    public function show(Request $request, Citizen $citizen): View
    {
        $user = $request->user();
        abort_unless($this->policy->performScopedAction($user, 'view_masked_citizens', $citizen->regionArray()), 403);

        $citizen->load(['municipality', 'posto', 'suco', 'aldeia', 'activeMembership.household', 'verificationCases.actor']);

        return view('citizens.show', [
            'citizen' => $citizen,
            'canEdit' => $this->policy->performScopedAction($user, 'edit_citizen_draft', $citizen->regionArray()),
            'canReveal' => $this->policy->performScopedAction($user, 'reveal_identity', $citizen->regionArray()),
            'canArchive' => $this->policy->performScopedAction($user, 'archive_citizen', $citizen->regionArray()),
        ]);
    }

    public function update(Request $request, Citizen $citizen): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->policy->performScopedAction($user, 'edit_citizen_draft', $citizen->regionArray()), 403);

        $validated = $request->validate([
            'legal_name' => ['required', 'string', 'min:2', 'max:180'],
            'dob_unknown' => ['nullable', 'boolean'],
            'dob' => ['required_unless:dob_unknown,1', 'nullable', 'date', 'before_or_equal:today'],
            'dob_unknown_reason' => ['required_if:dob_unknown,1', 'nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:M,F,other,unknown'],
            'bi_number' => ['nullable', 'string', 'max:40'],
            'address_landmark' => ['nullable', 'string', 'max:255'],
            'lock_version' => ['required', 'integer'],
        ]);

        $this->citizens->update($citizen, $validated, (int) $validated['lock_version'], $user);

        return redirect()->route('citizens.show', $citizen)->with('status', 'Citizen updated.');
    }

    public function archive(Request $request, Citizen $citizen): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->policy->performScopedAction($user, 'archive_citizen', $citizen->regionArray()), 403);

        $reason = (string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']])['reason'];
        $this->citizens->archive($citizen, $reason, $user);

        return redirect()->route('citizens.index')->with('status', 'Citizen archived.');
    }

    public function reveal(Request $request, Citizen $citizen): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->policy->performScopedAction($user, 'reveal_identity', $citizen->regionArray()), 403);

        $reason = (string) $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']])['reason'];
        $revealed = $this->citizens->revealIdentity($citizen, $reason, $user);

        return response()->json($revealed);
    }
}
