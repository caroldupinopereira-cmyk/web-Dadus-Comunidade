<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DadosComunidade — {{ __('ui.portal_subtitle') }}</title>
    <script>
        (function () {
            if (localStorage.getItem('dm_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B1420] text-[#0B1C30] dark:text-slate-100 flex flex-col relative">
    <!-- Fullscreen Uma Lulik Background -->
    <div class="fixed inset-0 -z-10 bg-cover bg-center bg-no-repeat"
         style="background-image: url('{{ asset('images/uma-lulik-portal.jpg') }}');">
        <div class="absolute inset-0 bg-gradient-to-b from-[#0B1420]/70 via-[#0B1420]/45 to-[#0B1420]/80"></div>
    </div>

    <header class="bg-[#172638]/85 backdrop-blur-md text-white border-b border-white/10 shrink-0">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-dadoscomunidade.png') }}" alt="DadosComunidade" class="h-9 w-9 rounded-lg bg-white p-0.5 object-contain shadow-xs">
                <div>
                    <p class="text-sm font-semibold tracking-tight">DadosComunidade</p>
                    <p class="text-[11px] text-slate-300">Timor-Leste</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="portal-theme-toggle" class="rounded-lg p-2 text-slate-200 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/40" aria-label="Toggle dark mode">
                    <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                    <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                </button>
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <label for="portal-locale" class="sr-only">Language</label>
                    <select id="portal-locale" name="locale" onchange="this.form.submit()" class="rounded-lg bg-white/10 border border-white/20 px-2.5 py-1 text-xs font-medium text-white focus:outline-none focus:ring-2 focus:ring-white/40">
                        <option value="tet" class="text-slate-900" @selected(app()->getLocale() === 'tet')>TET</option>
                        <option value="pt" class="text-slate-900" @selected(app()->getLocale() === 'pt')>PT</option>
                        <option value="en" class="text-slate-900" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-4 sm:py-6 flex flex-col justify-center space-y-5">
        <div class="text-center space-y-2">
            <div class="mx-auto inline-flex items-center justify-center rounded-xl bg-white/95 p-1.5 shadow-lg ring-1 ring-white/40">
                <img src="{{ asset('images/logo-dadoscomunidade.png') }}" alt="DadosComunidade" class="h-11 w-11 object-contain">
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white drop-shadow-md">DadosComunidade</h1>
            <p class="text-xs sm:text-sm text-slate-100 max-w-xl mx-auto drop-shadow">{{ __('ui.portal_subtitle') }}</p>
        </div>

        <div class="grid md:grid-cols-2 gap-5 items-stretch">
            <!-- Card 1: Public Citizen Registration -->
            <section class="group rounded-2xl bg-white/95 dark:bg-[#111D2D]/95 backdrop-blur-md border border-white/60 dark:border-[#28394F] border-t-4 border-t-[#135B91] p-5 sm:p-6 shadow-2xl transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_24px_48px_rgba(19,91,145,0.28)] flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#135B91] to-[#0D9488] text-white shadow-sm">
                            <i data-lucide="user-plus" class="w-5 h-5"></i>
                        </div>
                        <span class="rounded-full bg-[#E9F1FF] dark:bg-[#1B2B3F] px-3 py-1 text-[11px] font-semibold text-[#135B91] dark:text-[#9BCBFF]">
                            {{ __('ui.online') }} · Públiku
                        </span>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold text-[#0B1C30] dark:text-white">{{ __('ui.card_citizen_title') }}</h2>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('ui.card_citizen_desc') }}</p>
                    </div>
                    <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-[#16A34A] shrink-0"></i><span>{{ __('ui.stage_identity') }} &amp; {{ __('ui.stage_region') }}</span></li>
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-[#16A34A] shrink-0"></i><span>{{ __('ui.reference_code') }} (CIT-XXXXXXXX)</span></li>
                    </ul>
                </div>
                <a href="{{ route('public.register') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#135B91] to-[#0f4a77] hover:from-[#0f4a77] hover:to-[#0c3c61] text-white px-5 py-2.5 text-sm font-semibold shadow-md transition-all focus:outline-none focus:ring-2 focus:ring-[#135B91] focus:ring-offset-2">
                    <span>{{ __('ui.card_citizen_cta') }}</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-1"></i>
                </a>
            </section>

            <!-- Card 2: Admin & Authorized Officers -->
            <section class="group rounded-2xl bg-white/95 dark:bg-[#111D2D]/95 backdrop-blur-md border border-white/60 dark:border-[#28394F] border-t-4 border-t-[#172638] dark:border-t-teal-400 p-5 sm:p-6 shadow-2xl transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_24px_48px_rgba(23,38,56,0.35)] flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#172638] dark:bg-[#1B2B3F] text-white shadow-sm">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <span class="rounded-full bg-slate-100 dark:bg-[#1B2B3F] px-3 py-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                            RBAC · Login
                        </span>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold text-[#0B1C30] dark:text-white">{{ __('ui.card_officer_title') }}</h2>
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('ui.card_officer_desc') }}</p>
                    </div>
                    <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-[#135B91] dark:text-[#9BCBFF] shrink-0"></i><span>{{ __('ui.nav_verification') }} &amp; {{ __('ui.nav_households') }}</span></li>
                        <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-[#135B91] dark:text-[#9BCBFF] shrink-0"></i><span>{{ __('ui.nav_reports') }} &amp; {{ __('ui.nav_audit') }}</span></li>
                    </ul>
                </div>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#172638] hover:bg-[#0d1826] dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-5 py-2.5 text-sm font-semibold shadow-md transition-all focus:outline-none focus:ring-2 focus:ring-[#172638] focus:ring-offset-2">
                    <span>{{ __('ui.card_officer_cta') }}</span>
                    <i data-lucide="log-in" class="w-4 h-4 transition-transform group-hover:translate-x-0.5"></i>
                </a>
            </section>
        </div>
    </main>

    <footer class="border-t border-white/15 bg-[#172638]/80 backdrop-blur-md py-3 text-center text-xs text-slate-200 shrink-0">
        {{ __('ui.neutrality_notice') }}
    </footer>

    <script>
        document.getElementById('portal-theme-toggle')?.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('dm_theme', isDark ? 'dark' : 'light');
        });
    </script>
</body>
</html>
