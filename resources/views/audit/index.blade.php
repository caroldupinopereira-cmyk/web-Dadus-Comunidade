@extends('layouts.app')

@section('title', __('ui.nav_audit') . ' — DadosComunidade')
@section('header', __('ui.nav_audit'))

@section('content')
<div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
            <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">{{ __('ui.time_dili') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.actor') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.action') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.target') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.outcome') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-mono-code text-xs">{{ $log->created_at?->timezone(config('app.display_timezone', 'Asia/Dili'))->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 text-xs">{{ $log->actor?->name ?? __('ui.system_actor') }} ({{ $log->actor_role_code ?? '—' }})</td>
                        <td class="px-4 py-3 font-mono-code text-xs">{{ $log->action }}</td>
                        <td class="px-4 py-3 font-mono-code text-xs">{{ $log->target_type }}#{{ $log->target_id }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$log->outcome === 'success' ? 'verified' : 'rejected'" :label="$log->outcome" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">{{ __('ui.empty_state') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 dark:border-[#28394F] px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
