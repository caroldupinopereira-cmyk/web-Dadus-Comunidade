@extends('layouts.app')

@section('title', __('ui.nav_verification') . ' — DadosComunidade')
@section('header', __('ui.nav_verification'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-[#28394F]">
            <h2 class="text-sm font-semibold">{{ __('ui.verification_queue_title') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.code') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.legal_name') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.region') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.status') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.decision') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @forelse ($queue as $item)
                        <tr>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $item->internal_code }}</td>
                            <td class="px-4 py-3 font-medium">{{ $item->legal_name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $item->suco?->name_source }} · {{ $item->aldeia?->name_source }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$item->review_status" /></td>
                            <td class="px-4 py-3">
                                @if ($item->submitted_by === auth()->id())
                                    <span class="text-xs text-slate-400">{{ __('ui.own_submission_note') }}</span>
                                @else
                                    <form method="POST" action="{{ route('verification.decide', $item) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="lock_version" value="{{ $item->lock_version }}">
                                        <select name="decision" aria-label="{{ __('ui.decision') }}" class="rounded border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                                            <option value="approve">{{ __('ui.approve') }}</option>
                                            <option value="request_correction">{{ __('ui.request_correction') }}</option>
                                            <option value="reject">{{ __('ui.reject') }}</option>
                                        </select>
                                        <input type="text" name="reason" aria-label="{{ __('ui.reason_if_needed') }}" placeholder="{{ __('ui.reason_if_needed') }}" class="rounded border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                                        <button type="submit" class="rounded bg-[#135B91] text-white px-2.5 py-1 text-xs font-medium">{{ __('ui.submit') }}</button>
                                    </form>
                                @endif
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
    </div>

    @if ($canResolveMerge && $duplicates->isNotEmpty())
        <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 space-y-4">
            <h2 class="text-sm font-semibold">{{ __('ui.duplicate_candidates') }}</h2>
            @foreach ($duplicates as $dup)
                <div class="rounded-lg border border-slate-200 dark:border-[#28394F] p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                    <div>
                        <p class="font-medium">{{ $dup->citizenA?->legal_name }} ↔ {{ $dup->citizenB?->legal_name }} ({{ __('ui.score') }}: {{ $dup->similarity_score }})</p>
                        <p class="text-xs text-slate-500 font-mono-code">{{ $dup->citizenA?->internal_code }} / {{ $dup->citizenB?->internal_code }}</p>
                    </div>
                    <form method="POST" action="{{ route('verification.duplicates.resolve', $dup) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <select name="resolution" aria-label="{{ __('ui.decision') }}" class="rounded border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                            <option value="distinct">{{ __('ui.distinct') }}</option>
                            <option value="merge">{{ __('ui.merge') }}</option>
                        </select>
                        <select name="canonical_citizen_id" aria-label="{{ __('ui.canonical') }}" class="rounded border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                            <option value="{{ $dup->citizen_a_id }}">{{ __('ui.canonical') }}: {{ $dup->citizenA?->internal_code }}</option>
                            <option value="{{ $dup->citizen_b_id }}">{{ __('ui.canonical') }}: {{ $dup->citizenB?->internal_code }}</option>
                        </select>
                        <input type="text" name="reason" required minlength="5" aria-label="{{ __('ui.reason_placeholder') }}" placeholder="{{ __('ui.reason_placeholder') }}" class="rounded border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                        <button type="submit" class="rounded bg-[#135B91] text-white px-2.5 py-1 text-xs font-medium">{{ __('ui.resolve') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
