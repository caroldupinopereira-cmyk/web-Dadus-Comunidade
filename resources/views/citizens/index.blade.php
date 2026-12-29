@extends('layouts.app')

@section('title', __('ui.nav_citizens') . ' — DadosComunidade')
@section('header', __('ui.nav_citizens'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
        <form method="GET" action="{{ route('citizens.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label for="q" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('ui.search') }}</label>
                <input id="q" name="q" type="text" value="{{ $search }}" placeholder="{{ __('ui.search_citizen_placeholder') }}"
                       class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
            </div>
            <div>
                <label for="review_status" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('ui.verification_status') }}</label>
                <select id="review_status" name="review_status" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="">{{ __('ui.all') }}</option>
                    @foreach (['submitted', 'pending_review', 'needs_correction', 'verified', 'rejected'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="municipality_id" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">{{ __('ui.municipality_authority') }}</label>
                <select id="municipality_id" name="municipality_id" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="">{{ __('ui.all') }}</option>
                    @foreach ($municipalities as $m)
                        <option value="{{ $m->id }}" @selected($municipalityId === $m->id)>{{ $m->name_source }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-2 text-sm font-medium">{{ __('ui.filter') }}</button>
            <a href="{{ route('citizens.index') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] px-3.5 py-2 text-sm">{{ __('ui.reset') }}</a>
        </form>
    </div>

    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.code') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.legal_name') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.bi_masked') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.region') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.verification_status') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.duplicate') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($citizens as $c)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-[#162436]/50">
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $c->internal_code }}</td>
                            <td class="px-4 py-3 font-medium">{{ $c->legal_name }}</td>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $c->bi_masked ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                {{ $c->municipality?->name_source }} · {{ $c->suco?->name_source }} · {{ $c->aldeia?->name_source }}
                            </td>
                            <td class="px-4 py-3"><x-status-badge :status="$c->review_status" /></td>
                            <td class="px-4 py-3"><x-status-badge :status="$c->duplicate_flag" /></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('citizens.show', $c) }}" class="text-[#135B91] dark:text-[#9BCBFF] hover:underline font-medium text-xs">{{ __('ui.detail') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">{{ __('ui.empty_state') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 dark:border-[#28394F] px-4 py-3">
            {{ $citizens->links() }}
        </div>
    </div>
</div>
@endsection
