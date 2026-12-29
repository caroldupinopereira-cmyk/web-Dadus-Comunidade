@extends('layouts.app')

@section('title', __('ui.nav_regions') . ' — DadosComunidade')
@section('header', __('ui.nav_regions'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-semibold">{{ __('ui.regions_master_title') }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                {{ __('ui.active_version') }}: <span class="font-mono-code">{{ $version?->version_code ?? __('ui.not_loaded') }}</span>
                · {{ __('ui.atauro_note') }}
            </p>
        </div>

        <form method="GET" action="{{ route('regions.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="reg-search" class="sr-only">{{ __('ui.search') }}</label>
            <input id="reg-search" type="text" name="q" value="{{ $search }}" placeholder="{{ __('ui.search_suco_alias') }}"
                   class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
            <label for="reg-mun" class="sr-only">{{ __('ui.municipality_authority') }}</label>
            <select id="reg-mun" name="municipality_id" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
                <option value="">{{ __('ui.all_municipalities') }}</option>
                @foreach ($municipalities as $m)
                    <option value="{{ $m->id }}" @selected($municipalityId === $m->id)>{{ $m->name_source }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-[#135B91] text-white px-3.5 py-1.5 text-sm font-medium">{{ __('ui.filter') }}</button>
            <a href="{{ route('regions.index') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] px-3 py-1.5 text-sm">{{ __('ui.reset') }}</a>
        </form>
    </div>

    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.municipality_authority') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.posto_admin') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.suco') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.source_ordinal') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($sucos as $suco)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#162436]/50">
                            <td class="px-4 py-3 font-medium">{{ $suco->municipality?->name_source }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ $suco->posto?->name_source ?? __('ui.no_posto_atauro') }}
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $suco->name_source }}</td>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $suco->printed_ordinal ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-status-badge :status="$suco->is_active ? 'active' : 'inactive'" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('ui.empty_state') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sucos instanceof \Illuminate\Pagination\AbstractPaginator)
            <div class="border-t border-slate-200 dark:border-[#28394F] px-4 py-3">
                {{ $sucos->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
