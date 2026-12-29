<?php

namespace App\Modules\Regions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Regions\Models\Aldeia;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Models\Posto;
use App\Modules\Regions\Models\Suco;
use App\Modules\Regions\Services\RegionHierarchyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function __construct(
        private readonly RegionHierarchyService $regions,
        private readonly AccessPolicy $policy,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('view_regions'), 403);

        $search = trim((string) $request->query('q', ''));
        $municipalityId = $request->query('municipality_id') ? (int) $request->query('municipality_id') : null;

        $municipalities = Municipality::where('is_active', true)->orderBy('name_source')->get();
        $sucos = $search !== ''
            ? $this->regions->searchSucos($search, $municipalityId)
            : Suco::with(['municipality', 'posto'])
                ->where('is_active', true)
                ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
                ->orderBy('printed_ordinal')
                ->paginate(25)
                ->withQueryString();

        return view('regions.index', [
            'version' => $this->regions->activeVersion(),
            'municipalities' => $municipalities,
            'sucos' => $sucos,
            'search' => $search,
            'municipalityId' => $municipalityId,
            'canManageRegions' => $this->policy->manageRegions($user),
        ]);
    }

    public function postos(Municipality $municipality): JsonResponse
    {
        $postos = Posto::where('municipality_id', $municipality->id)
            ->where('is_active', true)
            ->orderBy('name_source')
            ->get(['id', 'name_source']);

        return response()->json(['postos' => $postos]);
    }

    public function sucos(Request $request, Municipality $municipality): JsonResponse
    {
        $postoId = $request->query('posto_id');

        $sucos = Suco::where('municipality_id', $municipality->id)
            ->where('is_active', true)
            ->when($postoId !== null && $postoId !== '', fn ($q) => $q->where('posto_id', (int) $postoId))
            ->when($postoId === '' || $postoId === null, function ($q) use ($municipality) {
                $hasPostos = Posto::where('municipality_id', $municipality->id)->where('is_active', true)->exists();
                if (! $hasPostos) {
                    $q->whereNull('posto_id');
                }
            })
            ->orderBy('name_source')
            ->get(['id', 'posto_id', 'name_source']);

        return response()->json(['sucos' => $sucos]);
    }

    public function aldeias(Suco $suco): JsonResponse
    {
        $aldeias = Aldeia::where('suco_id', $suco->id)
            ->where('is_active', true)
            ->orderBy('name_source')
            ->get(['id', 'name_source']);

        return response()->json(['aldeias' => $aldeias]);
    }
}
