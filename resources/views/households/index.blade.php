@extends('layouts.app')

@section('title', __('ui.nav_households') . ' — DadosComunidade')
@section('header', __('ui.nav_households'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.household_code') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.household_head') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.region') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.active_members') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($households as $hh)
                        <tr>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $hh->household_code }}</td>
                            <td class="px-4 py-3 font-medium">{{ $hh->head?->legal_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $hh->municipality?->name_source }} · {{ $hh->suco?->name_source }} · {{ $hh->aldeia?->name_source }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $hh->active_memberships_count }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$hh->status" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('ui.empty_state') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 dark:border-[#28394F] px-4 py-3">
            {{ $households->links() }}
        </div>
    </div>
</div>
@endsection
