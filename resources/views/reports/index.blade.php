@extends('layouts.app')

@section('title', __('ui.nav_reports') . ' — DadosComunidade')
@section('header', __('ui.nav_reports'))

@section('content')
<div class="space-y-6">
    @if ($canExport)
        <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold">{{ __('ui.aggregate_export_title') }}</h2>
                <p class="text-xs text-slate-500 mt-1">{{ __('ui.export_expiry_note') }}</p>
            </div>
            <form method="POST" action="{{ route('reports.export') }}" class="flex items-center gap-2">
                @csrf
                <label for="export-format" class="sr-only">{{ __('ui.format') }}</label>
                <select id="export-format" name="format" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
                    <option value="csv">CSV (UTF-8)</option>
                    <option value="xlsx">XLSX (CSV/Excel)</option>
                    <option value="pdf">PDF (A4 Printable)</option>
                </select>
                <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-1.5 text-sm font-medium">{{ __('ui.create_export') }}</button>
            </form>
        </div>
    @endif

    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-[#28394F]">
            <h2 class="text-sm font-semibold">{{ __('ui.export_history') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.format') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.snapshot') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.status') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.expires') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($exports as $job)
                        <tr>
                            <td class="px-4 py-3 font-mono-code uppercase text-xs">{{ $job->format }}</td>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $job->snapshot_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$job->status" /></td>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $job->expires_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($job->status === 'ready' && ! $job->isExpired())
                                    <a href="{{ route('reports.download', $job) }}" class="text-[#135B91] dark:text-[#9BCBFF] hover:underline text-xs font-medium">{{ __('ui.download') }}</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('ui.empty_state') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
