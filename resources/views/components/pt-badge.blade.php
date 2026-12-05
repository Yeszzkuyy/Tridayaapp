@props(['pt' => null, 'tone' => 'solid'])

@php
    $code = trim((string) $pt);
    $palette = $tone === 'muted'
        ? 'bg-slate-100 text-content-secondary dark:bg-slate-700 dark:text-content-secondary'
        : (\App\Models\Lead::PT_COLORS[$code] ?? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300');
@endphp

<span {{ $attributes->merge(['class' => "inline-flex min-w-[52px] items-center justify-center whitespace-nowrap rounded-lg px-2 py-0.5 text-center text-xs font-semibold {$palette}"]) }}>
    {{ $code !== '' ? $code : '-' }}
</span>
