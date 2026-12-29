@extends('layouts.app')

@section('title', __('ui.nav_offline') . ' — DadosComunidade')
@section('header', __('ui.nav_offline'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 space-y-4">
        <div>
            <h2 class="text-sm font-semibold">{{ __('ui.offline_activation_title') }}</h2>
            <p class="text-xs text-slate-500 mt-1">{{ __('ui.offline_shared_warning') }}</p>
        </div>

        <form method="POST" action="{{ route('offline.provision') }}" class="grid sm:grid-cols-3 gap-3 text-sm">
            @csrf
            <input id="device_uuid" name="device_uuid" type="text" required aria-label="{{ __('ui.device_uuid') }}" placeholder="{{ __('ui.device_uuid') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 font-mono-code text-xs">
            <input name="device_label" type="text" required aria-label="{{ __('ui.device_label') }}" placeholder="{{ __('ui.device_label') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
            <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-2 font-medium">{{ __('ui.activate_device') }}</button>
        </form>
    </div>

    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5">
        <h3 class="text-sm font-semibold mb-3">{{ __('ui.registered_devices') }}</h3>
        <ul class="space-y-2 text-sm">
            @forelse ($devices as $dev)
                <li class="flex items-center justify-between border-b border-slate-100 dark:border-[#28394F] pb-2">
                    <div>
                        <p class="font-medium">{{ $dev->device_label }}</p>
                        <p class="font-mono-code text-xs text-slate-500">{{ __('ui.expires_at') }}: {{ $dev->offline_expires_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <x-status-badge :status="$dev->isValidForOffline() ? 'active' : 'expired'" />
                </li>
            @empty
                <li class="text-slate-500 text-xs">{{ __('ui.empty_state') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('device_uuid');
    if (!input) return;
    let id = localStorage.getItem('dm_device_uuid');
    if (!id) {
        id = (crypto && crypto.randomUUID) ? crypto.randomUUID() : 'dev-' + Date.now();
        localStorage.setItem('dm_device_uuid', id);
    }
    input.value = id;
})();
</script>
@endpush
