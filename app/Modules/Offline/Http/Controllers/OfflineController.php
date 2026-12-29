<?php

namespace App\Modules\Offline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Offline\Models\OfflineDevice;
use App\Modules\Offline\Services\OfflineSyncService;
use App\Modules\Regions\Models\Municipality;
use App\Modules\Regions\Services\RegionHierarchyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfflineController extends Controller
{
    public function __construct(
        private readonly OfflineSyncService $offline,
        private readonly RegionHierarchyService $regions,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('offline_sync'), 403);

        return view('offline.index', [
            'devices' => OfflineDevice::where('user_id', $user->id)->latest('id')->get(),
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
            'regionVersion' => $this->regions->activeVersion()?->version_code,
        ]);
    }

    public function provision(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('offline_sync'), 403);

        $data = $request->validate([
            'device_uuid' => ['required', 'string', 'min:8', 'max:100'],
            'device_label' => ['required', 'string', 'min:2', 'max:120'],
            'is_shared_device' => ['nullable', 'boolean'],
        ]);

        $this->offline->provisionDevice(
            $user,
            $data['device_uuid'],
            $data['device_label'],
            (bool) ($data['is_shared_device'] ?? false)
        );

        return back()->with('status', 'Offline device provisioned for 24 hours.');
    }

    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasPermission('offline_sync'), 403);

        $data = $request->validate([
            'device_uuid' => ['required', 'string'],
            'operations' => ['required', 'array', 'max:50'],
            'operations.*.client_operation_id' => ['required', 'uuid'],
            'operations.*.region_version' => ['nullable', 'string'],
            'operations.*.device_claimed_at' => ['nullable', 'date'],
            'operations.*.payload' => ['required', 'array'],
        ]);

        $device = OfflineDevice::where('user_id', $user->id)
            ->where('device_uuid_hash', hash('sha256', trim($data['device_uuid'])))
            ->firstOrFail();

        $results = [];
        foreach ($data['operations'] as $op) {
            $results[$op['client_operation_id']] = $this->offline->syncOperation($user, $device, $op);
        }

        return response()->json(['results' => $results]);
    }
}
