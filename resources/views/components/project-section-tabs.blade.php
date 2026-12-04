@props([
    'active' => 'project',
    'sizingCount' => 0,
])

@php
    $tabs = [];

    if (auth()->user()?->can('view-technician')) {
        $tabs['project'] = [
            'label' => __('Project'),
            'url' => route('projects.index'),
            'icon' => 'folder',
        ];
        $tabs['sizing'] = [
            'label' => __('Sizing'),
            'url' => route('teknisi.sizing-projects.index'),
            'icon' => 'tools',
            'count' => $sizingCount,
        ];
    }
@endphp

@if(count($tabs) > 1)
    <nav class="inline-flex max-w-full gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1.5 dark:bg-slate-700/80"
         aria-label="{{ __('Project sections') }}">
        @foreach($tabs as $key => $meta)
            <a href="{{ $meta['url'] }}" wire:navigate.hover
               @if($active === $key) aria-current="page" @endif
               class="flex shrink-0 items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 sm:px-4 {{ $active === $key
                    ? 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                    : 'text-slate-500 hover:bg-slate-200 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-slate-100' }}">
                <x-icon name="{{ $meta['icon'] }}" class="h-4 w-4 {{ $active === $key ? 'text-accent-600 dark:text-accent-400' : '' }}" />
                <span class="whitespace-nowrap">{{ $meta['label'] }}</span>
                @isset($meta['count'])
                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full px-2 text-xs font-semibold tabular-nums {{ $active === $key
                        ? 'bg-accent-100 text-accent-800 dark:bg-accent-900 dark:text-accent-200'
                        : 'bg-slate-200 text-slate-600 dark:bg-slate-600 dark:text-slate-200' }}">{{ $meta['count'] }}</span>
                @endisset
            </a>
        @endforeach
    </nav>
@endif
