<?php

namespace App\Modules\Verification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Auth\Services\ScopeQueryService;
use App\Modules\Citizens\Models\Citizen;
use App\Modules\Verification\Models\DuplicateCandidate;
use App\Modules\Verification\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verification,
        private readonly ScopeQueryService $scopeQuery,
        private readonly AccessPolicy $policy,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('verify_citizen'), 403);

        $queueQuery = Citizen::with(['municipality', 'posto', 'suco', 'aldeia'])
            ->where('lifecycle_status', 'active')
            ->whereIn('review_status', ['submitted', 'pending_review', 'needs_correction']);
        $this->scopeQuery->applyRegionScope($queueQuery, $user);

        $duplicates = DuplicateCandidate::with(['citizenA', 'citizenB'])
            ->whereIn('status', ['suspected', 'under_review'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->filter(function (DuplicateCandidate $dup) use ($user) {
                return $this->policy->performScopedAction($user, 'verify_citizen', $dup->citizenA->regionArray())
                    && $this->policy->performScopedAction($user, 'verify_citizen', $dup->citizenB->regionArray());
            });

        return view('verification.index', [
            'queue' => $queueQuery->latest('id')->paginate(20),
            'duplicates' => $duplicates,
            'canResolveMerge' => $user->hasPermission('resolve_merge'),
        ]);
    }

    public function decide(Request $request, Citizen $citizen): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->policy->verifyCitizen($user, $citizen->regionArray(), $citizen->submitted_by), 403);

        $data = $request->validate([
            'decision' => ['required', 'string', 'in:approve,request_correction,reject'],
            'reason' => ['nullable', 'string', 'max:500'],
            'lock_version' => ['required', 'integer'],
        ]);

        $this->verification->decide($citizen, $data['decision'], $data['reason'] ?? null, (int) $data['lock_version'], $user);

        return back()->with('status', 'Verification decision recorded.');
    }

    public function resolveDuplicate(Request $request, DuplicateCandidate $candidate): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $this->policy->performScopedAction($user, 'resolve_merge', $candidate->citizenA->regionArray())
            && $this->policy->performScopedAction($user, 'resolve_merge', $candidate->citizenB->regionArray()),
            403
        );

        $data = $request->validate([
            'resolution' => ['required', 'string', 'in:distinct,merge'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'canonical_citizen_id' => ['nullable', 'integer'],
        ]);

        $this->verification->resolveDuplicate(
            $candidate,
            $data['resolution'],
            $data['reason'],
            $user,
            $data['canonical_citizen_id'] ? (int) $data['canonical_citizen_id'] : null
        );

        return back()->with('status', 'Duplicate resolution saved.');
    }
}
