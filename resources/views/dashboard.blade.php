@extends('layouts.app')

@section('title', __('ui.nav_dashboard') . ' — DadosComunidade')
@section('header', __('ui.nav_dashboard'))

@section('content')
@if ($summary)
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kpi-card title="Sidadaun Ativu" :value="number_format($summary['total_active'])" :subtitle="'Snapshot: ' . $summary['snapshot_at']" icon="users" />
            <x-kpi-card title="Verifikadu" :value="number_format($summary['verified_active'])" :subtitle="$summary['verified_pct'] !== null ? $summary['verified_pct'] . '%' : 'N/A'" icon="check-circle-2" />
            <x-kpi-card title="Hein Verifikasaun" :value="number_format($summary['pending_review'])" :subtitle="'Koreksaun: ' . $summary['needs_correction']" icon="clock" />
            <x-kpi-card title="Agregadu Ativu" :value="number_format($summary['total_households'])" :subtitle="'DOB Unknown: ' . $summary['dob_unknown']" icon="home" />
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
                <h2 class="text-sm font-semibold mb-4">Distribuisaun Status Verifikasaun</h2>
                <div class="h-64">
                    <canvas id="verificationChart" aria-label="Verification status chart"></canvas>
                </div>
            </div>

            <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
                <h2 class="text-sm font-semibold mb-4">Sumáriu Tekstuál (Aksesibilidade)</h2>
                <table class="min-w-full text-sm divide-y divide-slate-200 dark:divide-[#28394F]">
                    <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                        <tr><td class="py-2">Total Ativu</td><td class="py-2 text-right font-mono-code">{{ $summary['total_active'] }}</td></tr>
                        <tr><td class="py-2">Verifikadu</td><td class="py-2 text-right font-mono-code">{{ $summary['verified_active'] }}</td></tr>
                        <tr><td class="py-2">Hein Verifikasaun</td><td class="py-2 text-right font-mono-code">{{ $summary['pending_review'] }}</td></tr>
                        <tr><td class="py-2">Presiza Koreksaun</td><td class="py-2 text-right font-mono-code">{{ $summary['needs_correction'] }}</td></tr>
                        <tr><td class="py-2">DOB La Hatene</td><td class="py-2 text-right font-mono-code">{{ $summary['dob_unknown'] }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 text-sm text-slate-600 dark:text-slate-300">
        <p class="font-medium">Bem-vindu, {{ auth()->user()->name }} ({{ auth()->user()->activeRoleCode() ?? 'NO_ROLE' }}).</p>
        <p class="mt-1">Ita-nia papél la iha asesu ba estatístika rejistu populasaun; uza menu Governasaun iha sorin karuk.</p>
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
            labels: ['Verifikadu', 'Hein Verifikasaun', 'Presiza Koreksaun'],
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
