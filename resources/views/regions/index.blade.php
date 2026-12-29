@extends('layouts.app')

@section('title', __('ui.nav_regions') . ' — DadosComunidade')
@section('header', __('ui.nav_regions'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-semibold">Master Wilayah (Kandidat Terstruktur)</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Versi aktif: <span class="font-mono-code">{{ $version?->version_code ?? 'Belum dimuat' }}</span>
                · Ataúro menggunakan <span class="font-mono-code">posto_id = null</span> sesuai sumber resmi 2026.
            </p>
        </div>

        <form method="GET" action="{{ route('regions.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('ui.search') }} Suco / Alias..."
                   class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
            <select name="municipality_id" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
                <option value="">Semua Município / Otoritas</option>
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
                        <th class="px-4 py-3 text-left">Município / Otoritas</th>
                        <th class="px-4 py-3 text-left">Posto Administrativo</th>
                        <th class="px-4 py-3 text-left">Suco</th>
                        <th class="px-4 py-3 text-left">No. Urut Sumber</th>
                        <th class="px-4 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($sucos as $suco)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#162436]/50">
                            <td class="px-4 py-3 font-medium">{{ $suco->municipality?->name_source }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ $suco->posto?->name_source ?? '— (Tanpa Posto / Ataúro)' }}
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
