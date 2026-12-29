<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->validated('email')));
        $throttleKey = 'login:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->audit->log('auth.login_throttled', null, 'denied', 'user', null, null, [
                'email_hash' => hash('sha256', $email),
                'retry_after' => $seconds,
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $seconds])]);
        }

        $candidate = User::where('email', $email)->first();
        if ($candidate && ! $candidate->isActive()) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log('auth.login_inactive_rejected', $candidate, 'denied', 'user', $candidate->id);

            // Generic failed message so account status/existence is not leaked.
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        $remember = (bool) $request->boolean('remember');
        if (! Auth::attempt(['email' => $email, 'password' => (string) $request->validated('password')], $remember)) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log('auth.login_failed', $candidate, 'denied', 'user', $candidate?->id, null, [
                'email_hash' => hash('sha256', $email),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->log('auth.login_success', $user, 'success', 'user', $user->id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user) {
            $this->audit->log('auth.logout', $user, 'success', 'user', $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
