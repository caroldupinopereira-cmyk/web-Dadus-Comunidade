<?php

namespace App\Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['tet', 'pt', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? config('app.locale', 'tet');

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'tet';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
