@props(['title', 'value', 'subtitle' => null, 'icon' => 'users'])

<div class="rounded-xl bg-white dark:bg-[#111D2D] border border-slate-200 dark:border-[#28394F] p-5 shadow-xs">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $title }}</p>
            <p class="mt-2 text-2xl font-bold text-[#0B1C30] dark:text-slate-100 tabular-nums">{{ $value }}</p>
            @if ($subtitle)
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="rounded-lg bg-[#E9F1FF] dark:bg-[#1B2B3F] p-2.5 text-[#135B91] dark:text-[#9BCBFF]">
            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
        </div>
    </div>
</div>
