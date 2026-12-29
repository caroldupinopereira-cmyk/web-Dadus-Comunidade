<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.receipt_title') }} — DadosComunidade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F7FA] text-[#0B1C30] dark:bg-[#0B1420] dark:text-slate-100 flex items-center justify-center p-4">
    <main class="w-full max-w-md rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-6 text-center space-y-5 shadow-xs">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold text-xl">✓</div>
        <h1 class="text-lg font-bold text-[#135B91] dark:text-[#9BCBFF]">{{ __('ui.receipt_title') }}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('ui.receipt_message') }}</p>
        <div class="rounded-lg bg-slate-50 dark:bg-[#162436] border border-slate-200 dark:border-[#28394F] p-4">
            <p class="text-xs uppercase text-slate-500">{{ __('ui.reference_code') }}</p>
            <p class="mt-1 text-xl font-bold font-mono-code tracking-wider text-[#0B1C30] dark:text-white">{{ $referenceCode }}</p>
        </div>
        <a href="{{ route('public.register') }}" class="inline-block rounded-lg bg-[#135B91] text-white px-5 py-2.5 text-sm font-medium">
            {{ __('ui.register_another') }}
        </a>
    </main>
</body>
</html>
