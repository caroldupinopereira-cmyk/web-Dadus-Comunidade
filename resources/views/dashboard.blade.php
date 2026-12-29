@extends('layouts.app')

@section('title', __('ui.nav_dashboard') . ' — DadosComunidade')
@section('header', __('ui.nav_dashboard'))

@section('content')
@if ($summary)
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kpi-card :title="__('ui.active_citizens')" :value="number_format($summary['total_active'])" :subtitle="__('ui.snapshot') . ': ' . $summary['snapshot_at']" icon="users" />
            <x-kpi-card :title="__('ui.verified')" :value="number_format($summary['verified_active'])" :subtitle="$summary['verified_pct'] !== null ? $summary['verified_pct'] . '%' : 'N/A'" icon="check-circle-2" />
            <x-kpi-card :title="__('ui.pending_verification')" :value="number_format($summary['pending_review'])" :subtitle="__('ui.correction_needed') . ': ' . $summary['needs_correction']" icon="clock" />
            <x-kpi-card :title="__('ui.active_households')" :value="number_format($summary['total_households'])" :subtitle="__('ui.dob_unknown') . ': ' . $summary['dob_unknown']" icon="home" />
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
                <h2 class="text-sm font-semibold mb-4">{{ __('ui.verification_distribution') }}</h2>
                <div class="h-64">
                    <canvas id="verificationChart" aria-label="{{ __('ui.verification_distribution') }}"></canvas>
                </div>
            </div>

            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
                <h2 class="text-sm font-semibold mb-4">{{ __('ui.textual_summary') }}</h2>
                <table class="min-w-full text-sm divide-y divide-slate-200 dark:divide-[#28394F]">
                    <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                        <tr><td class="py-2">{{ __('ui.total_active') }}</td><td class="py-2 text-right font-mono-code">{{ $summary['total_active'] }}</td></tr>
                        <tr><td class="py-2">{{ __('ui.verified') }}</td><td class="py-2 text-right font-mono-code">{{ $summary['verified_active'] }}</td></tr>
                        <tr><td class="py-2">{{ __('ui.pending_verification') }}</td><td class="py-2 text-right font-mono-code">{{ $summary['pending_review'] }}</td></tr>
                        <tr><td class="py-2">{{ __('ui.correction_needed') }}</td><td class="py-2 text-right font-mono-code">{{ $summary['needs_correction'] }}</td></tr>
                        <tr><td class="py-2">{{ __('ui.dob_unknown') }}</td><td class="py-2 text-right font-mono-code">{{ $summary['dob_unknown'] }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 text-sm text-slate-600 dark:text-slate-300">
        <p class="font-medium">{{ __('ui.welcome_user', ['name' => auth()->user()->name, 'role' => auth()->user()->activeRoleCode() ?? 'NO_ROLE']) }}</p>
        <p class="mt-1">{{ __('ui.no_registry_access_note') }}</p>
    </div>
@endif
@endsection

@if ($summary)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('verificationChart');
    if (!ctx || !window.Chart) return;
    new window.Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: [@json(__('ui.verified')), @json(__('ui.pending_verification')), @json(__('ui.correction_needed'))],
            datasets: [{
                data: [{{ $summary['verified_active'] }}, {{ $summary['pending_review'] }}, {{ $summary['needs_correction'] }}],
                backgroundColor: ['#16A34A', '#135B91', '#F59E0B']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
@endif
