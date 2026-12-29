@extends('layouts.app')

@section('title', __('ui.nav_register') . ' — DadosComunidade')
@section('header', __('ui.nav_register'))

@section('content')
<div class="max-w-3xl mx-auto rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 space-y-6">
    <!-- 4-Stage Step Indicator -->
    <ol class="grid grid-cols-4 gap-2 text-xs font-medium" aria-label="Registration stages">
        @foreach ([1 => '1. Identidade', 2 => '2. Rejiaun', 3 => '3. Agregadu', 4 => '4. Revizaun'] as $idx => $label)
            <li data-step-pill="{{ $idx }}" class="rounded-lg px-3 py-2 text-center border {{ $idx === 1 ? 'bg-[#135B91] text-white border-[#135B91]' : 'border-slate-200 dark:border-[#28394F] text-slate-500' }}">
                {{ $label }}
            </li>
        @endforeach
    </ol>

    <form id="citizen-wizard-form" method="POST" action="{{ route('citizens.store') }}" class="space-y-6">
        @csrf

        <!-- Stage 1: Identity -->
        <section data-step="1" class="space-y-4">
            <h2 class="text-base font-semibold">1. Dadus Identidade</h2>
            <div>
                <label for="legal_name" class="block text-sm font-medium mb-1">Naran Legál *</label>
                <input id="legal_name" name="legal_name" type="text" value="{{ old('legal_name') }}" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="dob" class="block text-sm font-medium mb-1">Data Moris (DOB)</label>
                    <input id="dob" name="dob" type="date" value="{{ old('dob') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="gender" class="block text-sm font-medium mb-1">Jéneru (Opsionál)</label>
                    <select id="gender" name="gender" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">—</option>
                        <option value="M" @selected(old('gender') === 'M')>Mane</option>
                        <option value="F" @selected(old('gender') === 'F')>Feto</option>
                        <option value="unknown" @selected(old('gender') === 'unknown')>La hatene</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input id="dob_unknown" name="dob_unknown" type="checkbox" value="1" @checked(old('dob_unknown')) class="rounded border-slate-300">
                <label for="dob_unknown" class="text-sm">Data moris la hatene (presiza razaun)</label>
            </div>
            <div>
                <label for="dob_unknown_reason" class="block text-sm font-medium mb-1">Razaun DOB la hatene</label>
                <input id="dob_unknown_reason" name="dob_unknown_reason" type="text" value="{{ old('dob_unknown_reason') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="bi_number" class="block text-sm font-medium mb-1">BI (Se iha)</label>
                    <input id="bi_number" name="bi_number" type="text" value="{{ old('bi_number') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm font-mono-code">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium mb-1">Telefone (Opsionál)</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                </div>
            </div>
        </section>

        <!-- Stage 2: Region Hierarchy -->
        <section data-step="2" class="hidden space-y-4">
            <h2 class="text-base font-semibold">2. Rejiaun Administrativa</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="wiz_municipality" class="block text-sm font-medium mb-1">Município / Otoritas *</label>
                    <select id="wiz_municipality" name="municipality_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">Hili Município...</option>
                        @foreach ($municipalities as $m)
                            <option value="{{ $m->id }}">{{ $m->name_source }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="wiz_posto" class="block text-sm font-medium mb-1">Posto Administrativo (mamuk ba Ataúro)</label>
                    <select id="wiz_posto" name="posto_id" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">—</option>
                    </select>
                </div>
                <div>
                    <label for="wiz_suco" class="block text-sm font-medium mb-1">Suco *</label>
                    <select id="wiz_suco" name="suco_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">Hili Suco...</option>
                    </select>
                </div>
                <div>
                    <label for="wiz_aldeia" class="block text-sm font-medium mb-1">Aldeia *</label>
                    <select id="wiz_aldeia" name="aldeia_id" required class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                        <option value="">Hili Aldeia...</option>
                    </select>
                </div>
            </div>
        </section>

        <!-- Stage 3: Household -->
        <section data-step="3" class="hidden space-y-4">
            <h2 class="text-base font-semibold">3. Agregadu Familiár</h2>
            <div>
                <label for="household_id" class="block text-sm font-medium mb-1">Asosia ba Agregadu Ezistente (Opsionál)</label>
                <select id="household_id" name="household_id" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="">— La hili —</option>
                    @foreach ($households as $hh)
                        <option value="{{ $hh->id }}">{{ $hh->household_code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input id="create_household" name="create_household" type="checkbox" value="1" class="rounded border-slate-300">
                <label for="create_household" class="text-sm">Kria agregadu foun nu'udar Xefe Família</label>
            </div>
            <div>
                <label for="role_in_household" class="block text-sm font-medium mb-1">Papél iha Agregadu</label>
                <select id="role_in_household" name="role_in_household" class="w-full rounded-lg border border-slate-300 dark:border-[#28394F] bg-white dark:bg-[#162436] px-3 py-2 text-sm">
                    <option value="other">Membru Seluk</option>
                    <option value="head">Xefe Família</option>
                    <option value="spouse">Kaben-na'in</option>
                    <option value="child">Oan</option>
                </select>
            </div>
        </section>

        <!-- Stage 4: Review -->
        <section data-step="4" class="hidden space-y-4">
            <h2 class="text-base font-semibold">4. Revizaun molok Submete</h2>
            <div id="wizard-summary" class="rounded-lg bg-slate-50 dark:bg-[#162436] p-4 text-sm space-y-2"></div>
        </section>

        <div class="flex items-center justify-between pt-4 border-t border-slate-200 dark:border-[#28394F]">
            <button type="button" id="wiz-prev" class="hidden rounded-lg border border-slate-300 dark:border-[#28394F] px-4 py-2 text-sm">Fila</button>
            <div class="ml-auto flex gap-2">
                <button type="button" id="wiz-next" class="rounded-lg bg-[#135B91] text-white px-4 py-2 text-sm font-medium">Kontinua</button>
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
                ['Naran', document.getElementById('legal_name').value],
                ['DOB', document.getElementById('dob_unknown').checked ? 'Unknown' : document.getElementById('dob').value],
                ['Município', document.getElementById('wiz_municipality').selectedOptions[0]?.text || '—'],
                ['Suco', document.getElementById('wiz_suco').selectedOptions[0]?.text || '—'],
                ['Aldeia', document.getElementById('wiz_aldeia').selectedOptions[0]?.text || '—'],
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
        resetSelect(sucoSel, 'Hili Suco...');
        resetSelect(aldeiaSel, 'Hili Aldeia...');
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
        resetSelect(aldeiaSel, 'Hili Aldeia...');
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
