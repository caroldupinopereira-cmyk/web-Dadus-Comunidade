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
<body class="min-h-screen bg-[#F5F7FA] text-[#0B1C30] dark:bg-[#0B1420] dark:text-slate-100 flex flex-col">
    <header class="bg-[#172638] text-white border-b border-slate-800">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#135B91] font-bold">DC</div>
                <div>
                    <p class="text-sm font-semibold">DadosComunidade</p>
                    <p class="text-[11px] text-slate-300">Timor-Leste</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="portal-theme-toggle" class="rounded-lg p-2 text-slate-300 hover:bg-white/10" aria-label="Toggle dark mode">
                    <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                    <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                </button>
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <label for="portal-locale" class="sr-only">Language</label>
                    <select id="portal-locale" name="locale" onchange="this.form.submit()" class="rounded-lg bg-white/10 border border-white/20 px-2 py-1 text-xs text-white">
                        <option value="tet" class="text-slate-900" @selected(app()->getLocale() === 'tet')>TET</option>
                        <option value="pt" class="text-slate-900" @selected(app()->getLocale() === 'pt')>PT</option>
                        <option value="en" class="text-slate-900" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-12 flex flex-col justify-center space-y-8">
        <div class="text-center space-y-2">
            <h1 class="text-2xl sm:text-3xl font-bold text-[#0B1C30] dark:text-white">DadosComunidade</h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300">{{ __('ui.portal_subtitle') }}</p>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <!-- Card 1: Public Citizen Registration -->
            <section class="rounded-2xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 shadow-xs flex flex-col justify-between space-y-6">
                <div class="space-y-3">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[#E9F1FF] dark:bg-[#1B2B3F] text-[#135B91] dark:text-[#9BCBFF]">
                        <i data-lucide="user-plus" class="w-6 h-6"></i>
                    </div>
                    <h2 class="text-lg font-semibold">{{ __('ui.card_citizen_title') }}</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('ui.card_citizen_desc') }}</p>
                </div>
                <a href="{{ route('public.register') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#135B91] hover:bg-[#0f4a77] text-white px-5 py-3 text-sm font-semibold transition-colors">
                    <span>{{ __('ui.card_citizen_cta') }}</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </section>

            <!-- Card 2: Admin & Authorized Officers -->
            <section class="rounded-2xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 shadow-xs flex flex-col justify-between space-y-6">
                <div class="space-y-3">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 dark:bg-[#1B2B3F] text-[#172638] dark:text-slate-200">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <h2 class="text-lg font-semibold">{{ __('ui.card_officer_title') }}</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('ui.card_officer_desc') }}</p>
                </div>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#172638] hover:bg-[#0d1826] dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-5 py-3 text-sm font-semibold transition-colors">
                    <span>{{ __('ui.card_officer_cta') }}</span>
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                </a>
            </section>
        </div>
    </main>

    <footer class="border-t border-slate-200 dark:border-[#28394F] py-4 text-center text-xs text-slate-500">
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
