@props([
    'tabs' => [],
    'active' => '',
    'counts' => [],
    'routeName',
    'showZero' => false,
    'param' => 'tab',
    'ariaLabel' => null,
])

@php
    $items = [];
    $icons = [];

    foreach ($tabs as $key => $tab) {
        $count = (int) ($counts[$key] ?? 0);
        $icon = $tab['icon'] ?? null;

        $items[] = [
            'value' => (string) $key,
            'label' => (string) ($tab['label'] ?? $key),
            'url' => route($routeName, [$param => $key]),
            'badge' => ($showZero || $count > 0) ? $count : null,
            'icon' => $icon,
        ];

        if ($icon) {
            $icons[$icon] = true;
        }
    }

    $segmentId = 'request-hub-tabs-'.substr(md5($routeName.'|'.$param.'|'.$active), 0, 8);
    $segmentsLabel = $ariaLabel ?? __('Request types');
@endphp

<div class="mb-4 w-full overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
    {{-- Slider geser resmi (DESIGN_SYSTEM Bab 4.1). Ikon diambil dari template
         tersembunyi di bawah supaya tetap satu sumber dengan <x-icon>.
         mx-auto + w-max: tab tetap di tengah saat muat, dan bisa digeser
         dari sisi kiri saat layar sempit. --}}
    <div class="mx-auto flex w-max">
        <div id="{{ $segmentId }}"
             data-rubber-segment
             data-mode="navigate"
             data-items="{{ json_encode($items, JSON_UNESCAPED_UNICODE) }}"
             data-active="{{ $active }}"
             data-size="md"
             data-radius="12"
             data-label="{{ $segmentsLabel }}"></div>
    </div>

    <div class="hidden" aria-hidden="true">
        @foreach(array_keys($icons) as $icon)
            <span data-rs-icon="{{ $icon }}"><x-icon :name="$icon" class="h-4 w-4" /></span>
        @endforeach
    </div>

    @once
        @vite('resources/js/rubber-segment.jsx')
    @endonce

    <noscript>
        <nav aria-label="{{ $segmentsLabel }}"
             class="inline-flex w-max gap-1 rounded-2xl bg-slate-100 p-1.5 dark:bg-slate-700/80">
            @foreach($tabs as $key => $tab)
                @php($count = (int) ($counts[$key] ?? 0))
                <a href="{{ route($routeName, [$param => $key]) }}"
                   @if($active === $key) aria-current="page" @endif
                   class="flex shrink-0 items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active === $key
                        ? 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                        : 'text-slate-500 hover:bg-slate-200 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-slate-100' }}">
                    @if(!empty($tab['icon']))
                        <x-icon :name="$tab['icon']" class="h-4 w-4 {{ $active === $key ? 'text-accent-600 dark:text-accent-400' : '' }}" />
                    @endif
                    <span class="whitespace-nowrap">{{ $tab['label'] ?? $key }}</span>
                    @if($showZero || $count > 0)
                        <span class="inline-flex h-6 items-center justify-center rounded-full px-2 text-xs font-semibold tabular-nums {{ $active === $key
                            ? 'bg-accent-100 text-accent-800 dark:bg-accent-900 dark:text-accent-200'
                            : 'bg-slate-200 text-slate-600 dark:bg-slate-600 dark:text-slate-200' }}">{{ $count }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </noscript>
</div>
