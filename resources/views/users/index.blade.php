@extends('layouts.app')

@section('title', __('ui.nav_users') . ' — DadosComunidade')
@section('header', __('ui.nav_users'))

@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 space-y-4">
        <h2 class="text-sm font-semibold">{{ __('ui.provision_officer') }}</h2>
        <form method="POST" action="{{ route('users.store') }}" class="grid sm:grid-cols-3 gap-3 text-sm">
            @csrf
            <input name="name" type="text" required aria-label="{{ __('ui.full_name') }}" placeholder="{{ __('ui.full_name') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
            <input name="email" type="email" required aria-label="{{ __('ui.official_email') }}" placeholder="{{ __('ui.official_email') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
            <input name="password" type="password" required aria-label="{{ __('ui.password_min_10') }}" placeholder="{{ __('ui.password_min_10') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
            <select name="role_id" required aria-label="{{ __('ui.role_scope') }}" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>
                @endforeach
            </select>
            <select name="scope_level" required aria-label="Scope" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2">
                <option value="national">National</option>
                <option value="municipality">Municipality</option>
                <option value="suco">Suco</option>
                <option value="aldeia">Aldeia</option>
            </select>
            <button type="submit" class="rounded-lg bg-[#135B91] text-white px-4 py-2 font-medium">{{ __('ui.create_account') }}</button>
        </form>
    </div>

    <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-[#28394F] text-sm">
                <thead class="bg-slate-50 dark:bg-[#162436] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('ui.full_name') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.official_email') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.role_scope') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('ui.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-[#28394F]">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                            <td class="px-4 py-3 font-mono-code text-xs">{{ $u->email }}</td>
                            <td class="px-4 py-3 text-xs">{{ $u->activeAssignment?->role?->code ?? '—' }} ({{ $u->activeAssignment?->scope_level ?? '—' }})</td>
                            <td class="px-4 py-3"><x-status-badge :status="$u->status" /></td>
                            <td class="px-4 py-3 text-right">
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.toggle-status', $u) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-[#135B91] dark:text-[#9BCBFF] hover:underline">
                                            {{ $u->isActive() ? __('ui.deactivate') : __('ui.activate') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
