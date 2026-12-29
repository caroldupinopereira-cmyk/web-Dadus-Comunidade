@extends('layouts.app')

@section('title', __('ui.nav_settings') . ' — DadosComunidade')
@section('header', __('ui.nav_settings'))

@section('content')
<div class="max-w-2xl rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-6">
    <div class="rounded-lg bg-slate-50 dark:bg-[#162436] p-4 text-xs text-slate-600 dark:text-slate-300 space-y-1">
        <p class="font-semibold">Invariante Seguransa &amp; Neutralidade (Labele Desativa)</p>
        <p>• Masking BI/Eleitorál obrigatóriu iha servidor.</p>
        <p>• Proibisaun halibur preferénsia polítika individuál.</p>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4 text-sm">
        @csrf
        <div>
            <label for="default_locale" class="block font-medium mb-1">Lian Padraun (Default Locale)</label>
            <select id="default_locale" name="default_locale" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
                @php $loc = $settings['default_locale']->value['v'] ?? 'tet'; @endphp
                <option value="tet" @selected($loc === 'tet')>Tetum (tet)</option>
                <option value="pt" @selected($loc === 'pt')>Português (pt)</option>
                <option value="en" @selected($loc === 'en')>English (en)</option>
            </select>
        </div>
        <div>
            <label for="offline_window_hours" class="block font-medium mb-1">Durasaun Lisensa Offline (Oras, máx 24)</label>
            <input id="offline_window_hours" name="offline_window_hours" type="number" min="1" max="24"
                   value="{{ $settings['offline_window_hours']->value['v'] ?? 24 }}"
                   class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
        </div>
        <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-2 font-medium">{{ __('ui.save') }}</button>
    </form>
</div>
@endsection
