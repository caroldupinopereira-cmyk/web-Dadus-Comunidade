<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.public_portal_title') }} — DadosComunidade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F7FA] text-[#0B1C30] dark:bg-[#0B1420] dark:text-slate-100 flex flex-col">
    <header class="bg-[#172638] text-white border-b border-slate-800">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-dadoscomunidade.png') }}" alt="DadosComunidade" class="h-9 w-9 rounded-lg bg-white p-0.5 object-contain">
                <div>
                    <p class="text-sm font-semibold">DadosComunidade</p>
                    <p class="text-[11px] text-slate-300">Timor-Leste</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <label for="pub-locale" class="sr-only">Language</label>
                    <select id="pub-locale" name="locale" onchange="this.form.submit()" class="rounded-lg bg-white/10 border border-white/20 px-2 py-1 text-xs text-white">
                        <option value="tet" class="text-slate-900" @selected(app()->getLocale() === 'tet')>TET</option>
                        <option value="pt" class="text-slate-900" @selected(app()->getLocale() === 'pt')>PT</option>
                        <option value="en" class="text-slate-900" @selected(app()->getLocale() === 'en')>EN</option>
                    </select>
                </form>
                <a href="{{ route('public.portal') }}" class="rounded-lg border border-white/20 px-3 py-1.5 text-xs font-medium text-white hover:bg-white/10">
                    {{ __('ui.back_to_portal') }}
                </a>
                <a href="{{ route('login') }}" class="rounded-lg bg-[#135B91] hover:bg-[#0f4a77] px-3 py-1.5 text-xs font-medium text-white">
                    {{ __('ui.officer_login_link') }}
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-3xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-6 shadow-xs">
            <div>
                <h1 class="text-xl font-bold text-[#135B91] dark:text-[#9BCBFF]">{{ __('ui.public_portal_title') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ __('ui.public_portal_subtitle') }}</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-800 dark:text-red-200">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('public.register.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="legal_name" class="block text-sm font-medium mb-1">{{ __('ui.legal_name') }} *</label>
                    <input id="legal_name" name="legal_name" type="text" value="{{ old('legal_name') }}" required
                           class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="dob" class="block text-sm font-medium mb-1">{{ __('ui.dob_label') }}</label>
                        <input id="dob" name="dob" type="date" value="{{ old('dob') }}"
                               class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="gender" class="block text-sm font-medium mb-1">{{ __('ui.gender_optional') }}</label>
                        <select id="gender" name="gender" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                            <option value="">—</option>
                            <option value="M" @selected(old('gender') === 'M')>{{ __('ui.gender_male') }}</option>
                            <option value="F" @selected(old('gender') === 'F')>{{ __('ui.gender_female') }}</option>
                            <option value="unknown" @selected(old('gender') === 'unknown')>{{ __('ui.gender_unknown') }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input id="dob_unknown" name="dob_unknown" type="checkbox" value="1" @checked(old('dob_unknown')) class="rounded border-slate-300">
                    <label for="dob_unknown" class="text-sm">{{ __('ui.dob_unknown_check') }}</label>
                </div>

                <div>
                    <label for="dob_unknown_reason" class="block text-sm font-medium mb-1">{{ __('ui.dob_unknown_reason') }}</label>
                    <input id="dob_unknown_reason" name="dob_unknown_reason" type="text" value="{{ old('dob_unknown_reason') }}"
                           class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bi_number" class="block text-sm font-medium mb-1">{{ __('ui.bi_if_available') }}</label>
                        <input id="bi_number" name="bi_number" type="text" value="{{ old('bi_number') }}"
                               class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm font-mono-code">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium mb-1">{{ __('ui.phone_optional') }}</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                               class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200 dark:border-[#28394F]">
                    <div>
                        <label for="pub_municipality" class="block text-sm font-medium mb-1">{{ __('ui.municipality_authority') }} *</label>
                        <select id="pub_municipality" name="municipality_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                            <option value="">{{ __('ui.select_municipality') }}</option>
                            @foreach ($municipalities as $m)
                                <option value="{{ $m->id }}">{{ $m->name_source }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pub_posto" class="block text-sm font-medium mb-1">{{ __('ui.posto_blank_atauro') }}</label>
                        <select id="pub_posto" name="posto_id" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                            <option value="">—</option>
                        </select>
                    </div>
                    <div>
                        <label for="pub_suco" class="block text-sm font-medium mb-1">{{ __('ui.suco') }} *</label>
                        <select id="pub_suco" name="suco_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                            <option value="">{{ __('ui.select_suco') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="pub_aldeia" class="block text-sm font-medium mb-1">{{ __('ui.aldeia') }} *</label>
                        <select id="pub_aldeia" name="aldeia_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                            <option value="">{{ __('ui.select_aldeia') }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input id="create_household" name="create_household" type="checkbox" value="1" @checked(old('create_household')) class="rounded border-slate-300">
                    <label for="create_household" class="text-sm">{{ __('ui.create_new_household_head') }}</label>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full rounded-lg bg-[#135B91] hover:bg-[#0f4a77] text-white py-2.5 text-sm font-semibold">
                        {{ __('ui.submit_registration') }}
                    </button>
                </div>
            </form>
        </div>
    </main>

    <footer class="border-t border-slate-200 dark:border-[#28394F] py-4 text-center text-xs text-slate-500">
        {{ __('ui.neutrality_notice') }}
    </footer>

    <script>
    (function () {
        const munSel = document.getElementById('pub_municipality');
        const postoSel = document.getElementById('pub_posto');
        const sucoSel = document.getElementById('pub_suco');
        const aldeiaSel = document.getElementById('pub_aldeia');

        function resetSelect(sel, placeholder) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = placeholder;
            sel.replaceChildren(opt);
        }

        async function loadSucos(munId, postoId) {
            resetSelect(sucoSel, @json(__('ui.select_suco')));
            resetSelect(aldeiaSel, @json(__('ui.select_aldeia')));
            if (!munId) return;
            const url = `/regions/${munId}/sucos` + (postoId ? `?posto_id=${postoId}` : '');
            const res = await fetch(url);
            const data = await res.json();
            data.sucos.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name_source;
                sucoSel.appendChild(opt);
            });
        }

        munSel?.addEventListener('change', async () => {
            const munId = munSel.value;
            resetSelect(postoSel, '—');
            if (!munId) return;
            const res = await fetch(`/regions/${munId}/postos`);
            const data = await res.json();
            data.postos.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.name_source;
                postoSel.appendChild(opt);
            });
            if (data.postos.length === 0) {
                await loadSucos(munId, '');
            }
        });

        postoSel?.addEventListener('change', () => loadSucos(munSel.value, postoSel.value));

        sucoSel?.addEventListener('change', async () => {
            resetSelect(aldeiaSel, @json(__('ui.select_aldeia')));
            if (!sucoSel.value) return;
            const res = await fetch(`/regions/sucos/${sucoSel.value}/aldeias`);
            const data = await res.json();
            data.aldeias.forEach(a => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.name_source;
                aldeiaSel.appendChild(opt);
            });
        });
    })();
    </script>
</body>
</html>
