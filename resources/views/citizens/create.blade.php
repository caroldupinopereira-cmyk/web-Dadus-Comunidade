@extends('layouts.app')

@section('title', __('ui.nav_register') . ' — DadosComunidade')
@section('header', __('ui.nav_register'))

@section('content')
<div class="max-w-3xl mx-auto rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-6">
    <ol class="grid grid-cols-4 gap-2 text-xs font-medium" aria-label="Registration stages">
        @foreach ([1 => __('ui.stage_identity'), 2 => __('ui.stage_region'), 3 => __('ui.stage_household'), 4 => __('ui.stage_review')] as $idx => $label)
            <li data-step-pill="{{ $idx }}" class="rounded-lg px-3 py-2 text-center border {{ $idx === 1 ? 'bg-[#135B91] text-white border-[#135B91]' : 'border-slate-200 dark:border-[#28394F] text-slate-500' }}">
                {{ $label }}
            </li>
        @endforeach
    </ol>

    <form id="citizen-wizard-form" method="POST" action="{{ route('citizens.store') }}" class="space-y-6">
        @csrf

        <section data-step="1" class="space-y-4">
            <h2 class="text-base font-semibold">{{ __('ui.identity_data') }}</h2>
            <div>
                <label for="legal_name" class="block text-sm font-medium mb-1">{{ __('ui.legal_name') }} *</label>
                <input id="legal_name" name="legal_name" type="text" value="{{ old('legal_name') }}" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="dob" class="block text-sm font-medium mb-1">{{ __('ui.dob_label') }}</label>
                    <input id="dob" name="dob" type="date" value="{{ old('dob') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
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
                <input id="dob_unknown_reason" name="dob_unknown_reason" type="text" value="{{ old('dob_unknown_reason') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="bi_number" class="block text-sm font-medium mb-1">{{ __('ui.bi_if_available') }}</label>
                    <input id="bi_number" name="bi_number" type="text" value="{{ old('bi_number') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm font-mono-code">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium mb-1">{{ __('ui.phone_optional') }}</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <section data-step="2" class="hidden space-y-4">
            <h2 class="text-base font-semibold">{{ __('ui.region_data') }}</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="wiz_municipality" class="block text-sm font-medium mb-1">{{ __('ui.municipality_authority') }} *</label>
                    <select id="wiz_municipality" name="municipality_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">{{ __('ui.select_municipality') }}</option>
                        @foreach ($municipalities as $m)
                            <option value="{{ $m->id }}">{{ $m->name_source }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="wiz_posto" class="block text-sm font-medium mb-1">{{ __('ui.posto_blank_atauro') }}</label>
                    <select id="wiz_posto" name="posto_id" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">—</option>
                    </select>
                </div>
                <div>
                    <label for="wiz_suco" class="block text-sm font-medium mb-1">{{ __('ui.suco') }} *</label>
                    <select id="wiz_suco" name="suco_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">{{ __('ui.select_suco') }}</option>
                    </select>
                </div>
                <div>
                    <label for="wiz_aldeia" class="block text-sm font-medium mb-1">{{ __('ui.aldeia') }} *</label>
                    <select id="wiz_aldeia" name="aldeia_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">{{ __('ui.select_aldeia') }}</option>
                    </select>
                </div>
            </div>
        </section>

        <section data-step="3" class="hidden space-y-4">
            <h2 class="text-base font-semibold">{{ __('ui.household_data') }}</h2>
            <div>
                <label for="household_id" class="block text-sm font-medium mb-1">{{ __('ui.associate_household') }}</label>
                <select id="household_id" name="household_id" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="">{{ __('ui.not_selected') }}</option>
                    @foreach ($households as $hh)
                        <option value="{{ $hh->id }}">{{ $hh->household_code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input id="create_household" name="create_household" type="checkbox" value="1" class="rounded border-slate-300">
                <label for="create_household" class="text-sm">{{ __('ui.create_new_household_head') }}</label>
            </div>
            <div>
                <label for="role_in_household" class="block text-sm font-medium mb-1">{{ __('ui.role_in_household') }}</label>
                <select id="role_in_household" name="role_in_household" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="other">{{ __('ui.role_other') }}</option>
                    <option value="head">{{ __('ui.role_head') }}</option>
                    <option value="spouse">{{ __('ui.role_spouse') }}</option>
                    <option value="child">{{ __('ui.role_child') }}</option>
                </select>
            </div>
        </section>

        <section data-step="4" class="hidden space-y-4">
            <h2 class="text-base font-semibold">{{ __('ui.review_before_submit') }}</h2>
            <div id="wizard-summary" class="rounded-lg bg-slate-50 dark:bg-[#162436] p-4 text-sm space-y-2"></div>
        </section>

        <div class="flex items-center justify-between pt-4 border-t border-slate-200 dark:border-[#28394F]">
            <button type="button" id="wiz-prev" class="hidden rounded-lg border border-slate-300 dark:border-[#28394F] px-4 py-2 text-sm">{{ __('ui.back') }}</button>
            <div class="ml-auto flex gap-2">
                <button type="button" id="wiz-next" class="rounded-lg bg-[#135B91] text-white px-4 py-2 text-sm font-medium">{{ __('ui.continue') }}</button>
                <button type="submit" id="wiz-submit" class="hidden rounded-lg bg-[#006E2D] text-white px-4 py-2 text-sm font-medium">{{ __('ui.submit') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    let step = 1;
    const sections = document.querySelectorAll('[data-step]');
    const pills = document.querySelectorAll('[data-step-pill]');
    const prevBtn = document.getElementById('wiz-prev');
    const nextBtn = document.getElementById('wiz-next');
    const submitBtn = document.getElementById('wiz-submit');

    function renderStep() {
        sections.forEach(s => s.classList.toggle('hidden', Number(s.dataset.step) !== step));
        pills.forEach(p => {
            const active = Number(p.dataset.stepPill) === step;
            p.className = active
                ? 'rounded-lg px-3 py-2 text-center border bg-[#135B91] text-white border-[#135B91]'
                : 'rounded-lg px-3 py-2 text-center border border-slate-200 dark:border-[#28394F] text-slate-500';
        });
        prevBtn.classList.toggle('hidden', step === 1);
        nextBtn.classList.toggle('hidden', step === 4);
        submitBtn.classList.toggle('hidden', step !== 4);

        if (step === 4) {
            const summary = document.getElementById('wizard-summary');
            summary.replaceChildren();
            const rows = [
                [@json(__('ui.legal_name')), document.getElementById('legal_name').value],
                [@json(__('ui.dob_label')), document.getElementById('dob_unknown').checked ? @json(__('ui.gender_unknown')) : document.getElementById('dob').value],
                [@json(__('ui.municipality_authority')), document.getElementById('wiz_municipality').selectedOptions[0]?.text || '—'],
                [@json(__('ui.suco')), document.getElementById('wiz_suco').selectedOptions[0]?.text || '—'],
                [@json(__('ui.aldeia')), document.getElementById('wiz_aldeia').selectedOptions[0]?.text || '—'],
            ];
            rows.forEach(([k, v]) => {
                const p = document.createElement('p');
                const strong = document.createElement('strong');
                strong.textContent = k + ': ';
                p.appendChild(strong);
                p.appendChild(document.createTextNode(v || '—'));
                summary.appendChild(p);
            });
        }
    }

    prevBtn?.addEventListener('click', () => { if (step > 1) { step--; renderStep(); } });
    nextBtn?.addEventListener('click', () => { if (step < 4) { step++; renderStep(); } });

    const munSel = document.getElementById('wiz_municipality');
    const postoSel = document.getElementById('wiz_posto');
    const sucoSel = document.getElementById('wiz_suco');
    const aldeiaSel = document.getElementById('wiz_aldeia');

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

    renderStep();
})();
</script>
@endpush
