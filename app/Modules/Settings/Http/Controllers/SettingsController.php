<?php

namespace App\Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Settings\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly AccessPolicy $policy,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($this->policy->manageTechnicalSettings($request->user()), 403);

        return view('settings.index', [
            'settings' => SystemSetting::all()->keyBy('key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($this->policy->manageTechnicalSettings($actor), 403);

        $data = $request->validate([
            'default_locale' => ['required', 'string', 'in:tet,pt,en'],
            'offline_window_hours' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        foreach ($data as $key => $value) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => ['v' => $value], 'updated_by' => $actor->id, 'updated_at' => now()]
            );
        }

        $this->audit->log('settings.updated', $actor, 'success', 'system_settings', null, null, $data);

        return back()->with('status', 'Technical settings updated.');
    }
}
