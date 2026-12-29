@php
    $user = auth()->user();
    $navGroups = [
        [
            'label' => null,
            'items' => [
                ['route' => 'dashboard', 'label' => __('ui.nav_dashboard'), 'icon' => 'layout-dashboard', 'perm' => 'view_dashboard_reports'],
                ['route' => 'citizens.index', 'label' => __('ui.nav_citizens'), 'icon' => 'users', 'perm' => 'view_masked_citizens'],
                ['route' => 'citizens.create', 'label' => __('ui.nav_register'), 'icon' => 'user-plus', 'perm' => 'create_citizen_draft'],
                ['route' => 'households.index', 'label' => __('ui.nav_households'), 'icon' => 'home', 'perm' => 'manage_households'],
                ['route' => 'regions.index', 'label' => __('ui.nav_regions'), 'icon' => 'map-pin', 'perm' => 'view_regions'],
                ['route' => 'verification.index', 'label' => __('ui.nav_verification'), 'icon' => 'check-circle-2', 'perm' => 'verify_citizen'],
                ['route' => 'reports.index', 'label' => __('ui.nav_reports'), 'icon' => 'bar-chart-3', 'perm' => 'view_dashboard_reports'],
                ['route' => 'offline.index', 'label' => __('ui.nav_offline'), 'icon' => 'wifi-off', 'perm' => 'offline_sync'],
            ],
        ],
        [
            'label' => __('ui.nav_governance'),
            'items' => [
                ['route' => 'users.index', 'label' => __('ui.nav_users'), 'icon' => 'shield', 'perm' => 'manage_accounts'],
                ['route' => 'audit.index', 'label' => __('ui.nav_audit'), 'icon' => 'file-text', 'perm' => 'view_domain_audit', 'alt_perm' => 'view_system_audit'],
                ['route' => 'settings.index', 'label' => __('ui.nav_settings'), 'icon' => 'settings', 'perm' => 'manage_technical_settings'],
            ],
        ],
    ];
@endphp

<nav aria-label="Main Navigation" class="space-y-6">
    @foreach ($navGroups as $group)
        @php
            $visibleItems = collect($group['items'])->filter(function ($item) use ($user) {
                if (! $user) return false;
                if (\Illuminate\Support\Facades\Route::has($item['route']) === false) return false;
                if ($user->hasPermission($item['perm'])) return true;
                return isset($item['alt_perm']) && $user->hasPermission($item['alt_perm']);
            });
        @endphp

        @if ($visibleItems->isNotEmpty())
            <div class="space-y-1">
                @if ($group['label'])
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        {{ $group['label'] }}
                    </p>
                @endif
                @foreach ($visibleItems as $item)
                    @php $active = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors {{ $active ? 'bg-[#135B91] text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    @endforeach
</nav>
