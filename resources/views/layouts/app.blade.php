<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DadosComunidade')</title>
    <script>
        (function () {
            const theme = localStorage.getItem('dm_theme');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#F5F7FA] text-[#0B1C30] dark:bg-[#0B1420] dark:text-slate-100 antialiased">
<div class="min-h-screen flex">
    <!-- Desktop Sidebar (256px) -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-[#172638] text-white border-r border-slate-800 print:hidden">
        <div class="flex h-16 items-center gap-3 px-5 border-b border-white/10">
            <img src="{{ asset('images/logo-dadoscomunidade.png') }}" alt="DadosComunidade" class="h-9 w-9 rounded-lg bg-white p-0.5 object-contain shrink-0">
            <div class="min-w-0">
                <p class="text-sm font-semibold tracking-tight truncate">DadosComunidade</p>
                <p class="text-[11px] text-slate-400 truncate">Timor-Leste</p>
            </div>
        </div>
        <div class="flex-1 overflow-y-auto px-3 py-4">
            @include('partials.nav-items')
        </div>
        <div class="border-t border-white/10 p-4 text-xs text-slate-300 space-y-1">
            <p class="font-medium truncate">{{ auth()->user()?->name }}</p>
            <p class="font-mono-code text-[11px] text-slate-400">
                {{ auth()->user()?->activeRoleCode() ?? 'NO_ROLE' }}
                @if (auth()->user()?->activeAssignment?->scope_level)
                    · {{ strtoupper(auth()->user()->activeAssignment->scope_level) }}
                @endif
            </p>
        </div>
    </aside>

    <!-- Mobile Drawer -->
    <div id="mobile-drawer" class="fixed inset-0 z-50 hidden lg:hidden print:hidden" role="dialog" aria-modal="true" aria-label="Navigation Menu">
        <div id="mobile-drawer-backdrop" class="fixed inset-0 bg-slate-950/60"></div>
        <aside class="relative flex w-64 max-w-[85vw] h-full flex-col bg-[#172638] text-white shadow-xl">
            <div class="flex h-16 items-center justify-between px-4 border-b border-white/10">
                <span class="text-sm font-semibold">DadosComunidade</span>
                <button type="button" id="mobile-drawer-close" class="rounded-lg p-1.5 text-slate-300 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white" aria-label="Close menu">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto px-3 py-4">
                @include('partials.nav-items')
            </div>
        </aside>
    </div>

    <!-- Main Content Column -->
    <div class="flex-1 flex flex-col lg:pl-64 min-w-0">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 bg-white/95 dark:bg-[#111D2D]/95 backdrop-blur border-b border-slate-200 dark:border-[#28394F] px-4 sm:px-6 print:hidden">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="mobile-drawer-open" aria-controls="mobile-drawer" aria-expanded="false"
                        class="lg:hidden rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#135B91]" aria-label="Open menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <h1 class="text-base sm:text-lg font-semibold truncate">@yield('header', 'DadosComunidade')</h1>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <span id="network-status-pill" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    <span id="network-status-text">{{ __('ui.online') }}</span>
                </span>

                <button type="button" id="theme-toggle" class="rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#135B91]" aria-label="Toggle dark mode">
                    <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                    <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                </button>

                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <label for="header-locale" class="sr-only">Language</label>
                    <select id="header-locale" name="locale" onchange="this.form.submit()" class="rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-2 py-1 text-xs">
                        <option value="tet" @selected(app()->getLocale() === 'tet')>TET</option>
                        <option value="pt" @selected(app()->getLocale() === 'pt')>PT</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 dark:border-[#28394F] px-3 py-1.5 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#135B91]">
                        {{ __('ui.logout') }}
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-800 dark:text-red-200">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-slate-200 dark:border-[#28394F] px-4 sm:px-6 py-3 text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center justify-between gap-2 print:hidden">
            <span>{{ __('ui.neutrality_notice') }}</span>
            <span class="font-mono-code">TZ: {{ config('app.display_timezone', 'Asia/Dili') }}</span>
        </footer>
    </div>
</div>

<script>
    (function () {
        const drawer = document.getElementById('mobile-drawer');
        const openBtn = document.getElementById('mobile-drawer-open');
        const closeBtn = document.getElementById('mobile-drawer-close');
        const backdrop = document.getElementById('mobile-drawer-backdrop');

        function toggleDrawer(open) {
            if (!drawer || !openBtn) return;
            drawer.classList.toggle('hidden', !open);
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) closeBtn?.focus();
            else openBtn.focus();
        }

        openBtn?.addEventListener('click', () => toggleDrawer(true));
        closeBtn?.addEventListener('click', () => toggleDrawer(false));
        backdrop?.addEventListener('click', () => toggleDrawer(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
                toggleDrawer(false);
            }
        });

        document.getElementById('theme-toggle')?.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('dm_theme', isDark ? 'dark' : 'light');
        });

        function updateNetworkBadge() {
            const pill = document.getElementById('network-status-pill');
            const text = document.getElementById('network-status-text');
            if (!pill || !text) return;
            const online = navigator.onLine;
            text.textContent = online ? @json(__('ui.online')) : @json(__('ui.offline'));
            pill.className = online
                ? 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                : 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
        }
        window.addEventListener('online', updateNetworkBadge);
        window.addEventListener('offline', updateNetworkBadge);
        updateNetworkBadge();
    })();
</script>
@stack('scripts')
</body>
</html>
