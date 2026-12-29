@extends('layouts.app')

@section('title', $citizen->legal_name . ' — DadosComunidade')
@section('header', $citizen->legal_name)

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-mono-code text-xs text-slate-500">{{ $citizen->internal_code }} · v{{ $citizen->lock_version }}</p>
                    <h2 class="text-lg font-semibold mt-0.5">{{ $citizen->legal_name }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    <x-status-badge :status="$citizen->lifecycle_status" />
                    <x-status-badge :status="$citizen->review_status" />
                    <x-status-badge :status="$citizen->duplicate_flag" />
                </div>
            </div>

            <dl class="grid sm:grid-cols-2 gap-4 text-sm pt-2">
                <div>
                    <dt class="text-xs text-slate-500">{{ __('ui.dob_label') }}</dt>
                    <dd class="font-medium">{{ $citizen->dob_unknown ? __('ui.gender_unknown') . ' (' . ($citizen->dob_unknown_reason ?? '-') . ')' : ($citizen->dob?->format('Y-m-d') ?? '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('ui.region') }}</dt>
                    <dd class="font-medium">
                        {{ $citizen->municipality?->name_source }} / {{ $citizen->posto?->name_source ?? '—' }} / {{ $citizen->suco?->name_source }} / {{ $citizen->aldeia?->name_source }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('ui.bi_masked') }}</dt>
                    <dd id="bi-display" class="font-mono-code font-medium">{{ $citizen->bi_masked ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">{{ __('ui.active_household') }}</dt>
                    <dd class="font-mono-code font-medium">{{ $citizen->activeMembership?->household?->household_code ?? '—' }}</dd>
                </div>
            </dl>

            @if ($canReveal)
                <div class="pt-4 border-t border-slate-200 dark:border-[#28394F]">
                    <form id="reveal-form" class="flex flex-wrap items-center gap-2">
                        <label for="reveal-reason" class="sr-only">{{ __('ui.reveal_reason_placeholder') }}</label>
                        <input type="text" id="reveal-reason" placeholder="{{ __('ui.reveal_reason_placeholder') }}" required minlength="3"
                               class="flex-1 min-w-[200px] rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
                        <button type="submit" class="rounded-lg bg-amber-600 text-white px-3.5 py-1.5 text-xs font-medium">{{ __('ui.reveal_identity') }}</button>
                    </form>
                </div>
            @endif
        </div>

        @if ($canEdit && $citizen->lifecycle_status === 'active')
            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-4">
                <h3 class="text-sm font-semibold">{{ __('ui.edit_data') }}</h3>
                <form method="POST" action="{{ route('citizens.update', $citizen) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="lock_version" value="{{ $citizen->lock_version }}">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_legal_name" class="block text-xs font-medium mb-1">{{ __('ui.legal_name') }}</label>
                            <input id="edit_legal_name" name="legal_name" type="text" value="{{ $citizen->legal_name }}" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="edit_dob" class="block text-xs font-medium mb-1">{{ __('ui.dob_label') }}</label>
                            <input id="edit_dob" name="dob" type="date" value="{{ $citizen->dob?->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-2 text-sm font-medium">{{ __('ui.save') }}</button>
                </form>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 space-y-3">
            <h3 class="text-sm font-semibold">{{ __('ui.verification_history') }}</h3>
            <ul class="space-y-2 text-xs">
                @forelse ($citizen->verificationCases as $vc)
                    <li class="border-l-2 border-[#135B91] pl-3 py-1">
                        <p class="font-semibold">{{ $vc->action }} (v{{ $vc->citizen_lock_version }})</p>
                        <p class="text-slate-500">{{ $vc->actor?->name }} · {{ $vc->created_at?->timezone(config('app.display_timezone', 'Asia/Dili'))->format('Y-m-d H:i') }}</p>
                        @if ($vc->reason)
                            <p class="mt-0.5 text-slate-600 dark:text-slate-300">{{ $vc->reason }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-slate-500">{{ __('ui.empty_state') }}</li>
                @endforelse
            </ul>
        </div>

        @if ($canArchive && $citizen->lifecycle_status === 'active')
            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-red-200 dark:border-red-900/50 p-5 space-y-3">
                <h3 class="text-sm font-semibold text-red-700 dark:text-red-400">{{ __('ui.archive_record') }}</h3>
                <form method="POST" action="{{ route('citizens.archive', $citizen) }}" class="space-y-3">
                    @csrf
                    <label for="archive-reason" class="sr-only">{{ __('ui.archive_reason_placeholder') }}</label>
                    <input id="archive-reason" type="text" name="reason" required minlength="5" placeholder="{{ __('ui.archive_reason_placeholder') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-1.5 text-sm">
                    <button type="submit" class="w-full rounded-lg bg-red-600 text-white py-2 text-xs font-medium">{{ __('ui.archive_button') }}</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('reveal-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const reason = document.getElementById('reveal-reason').value;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const res = await fetch(@json(route('citizens.reveal', $citizen)), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
        body: JSON.stringify({ reason })
    });
    if (!res.ok) return;
    const data = await res.json();
    document.getElementById('bi-display').textContent = data.bi || '—';
});
</script>
@endpush
