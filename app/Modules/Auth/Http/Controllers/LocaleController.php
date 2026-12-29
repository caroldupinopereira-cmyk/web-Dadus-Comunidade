<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    private const SUPPORTED = ['tet', 'pt', 'en'];

    public function switch(Request $request): RedirectResponse
    {
        $locale = (string) $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', self::SUPPORTED)],
        ])['locale'];

        $request->session()->put('locale', $locale);

        if ($request->user()) {
            $request->user()->forceFill(['locale' => $locale])->save();
        }

        return back();
    }
}
