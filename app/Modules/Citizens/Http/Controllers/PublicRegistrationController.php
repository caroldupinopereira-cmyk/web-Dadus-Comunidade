<?php

namespace App\Modules\Citizens\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Citizens\Http\Requests\PublicCitizenRequest;
use App\Modules\Citizens\Services\CitizenService;
use App\Modules\Regions\Models\Municipality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PublicRegistrationController extends Controller
{
    public function __construct(
        private readonly CitizenService $citizens,
        private readonly AuditService $audit,
    ) {
    }

    public function portal(): View
    {
        return view('public.portal');
    }

    public function show(): View
    {
        return view('public.register', [
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
        ]);
    }

    public function store(PublicCitizenRequest $request): RedirectResponse
    {
        $throttleKey = 'public_register:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->audit->log('citizen.public_throttled', null, 'denied', 'citizen', null, null, [
                'retry_after' => $seconds,
            ]);

            return back()
                ->withInput($request->except(['bi_number', 'electoral_number']))
                ->withErrors(['legal_name' => __('auth.throttle', ['seconds' => $seconds])]);
        }

        RateLimiter::hit($throttleKey, 600);

        $citizen = $this->citizens->register($request->validated(), null);

        return redirect()
            ->route('public.receipt')
            ->with('reference_code', $citizen->internal_code);
    }

    public function receipt(): View|RedirectResponse
    {
        $code = session('reference_code');
        if (! $code) {
            return redirect()->route('public.register');
        }

        return view('public.receipt', ['referenceCode' => $code]);
    }
}
