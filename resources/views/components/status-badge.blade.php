@props(['status', 'label' => null])

@php
    $styles = match ($status) {
        'verified', 'active', 'ready', 'synced', 'resolved_distinct', 'resolved_merged' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
        'pending_review', 'submitted', 'needs_correction', 'queued', 'processing', 'suspected', 'under_review', 'local_draft' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        'rejected', 'archived', 'merged_inactive', 'failed', 'expired', 'conflict', 'rejected_by_server', 'inactive' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {$styles}"]) }}>
    {{ $label ?? str_replace('_', ' ', ucfirst((string) $status)) }}
</span>
