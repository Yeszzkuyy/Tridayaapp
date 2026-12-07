@props([
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => null,
    'tags' => false,
    'autosubmit' => false,
    'label' => null,
    'full' => true,
    'emptyLabel' => null,
    'empty' => true,
    'required' => false,
    'error' => null,
    'id' => null,
    'size' => 'md',
    'menuWidth' => null,
    'searchable' => false,
    'searchPlaceholder' => null,
])

@php
    $placeholder ??= __('Select…');
    $label ??= $placeholder;
    // Opsi ber-key (mis. id => nama) memakai key sebagai value agar filter
    // menerima id; daftar biasa memakai nilainya. Hasil wajib array (list)
    // karena dropdown dipasang dari JSON array, bukan object.
    $list = collect($options)->all();
    $keyed = ! array_is_list($list);
    // Baris kosong di menu agar pilihan bisa dikosongkan lagi (seperti <option value="">).
    $mapped = collect($list)->map(fn ($o, $k) => is_array($o)
        ? ['value' => (string) ($o['value'] ?? ''), 'label' => $o['label'] ?? '', 'tag' => $o['tag'] ?? null]
        : ['value' => (string) ($keyed ? $k : $o), 'label' => (string) $o])
        ->values()->all();
    $items = $empty
        ? array_merge([['value' => '', 'label' => $emptyLabel ?? $placeholder]], $mapped)
        : $mapped;
    $value = (string) $value;
@endphp

<div {{ $attributes->merge(['class' => 'glide-select-root']) }}>
    <input type="hidden" name="{{ $name }}" @if($id) id="{{ $id }}" @endif value="{{ $value }}">
    <div data-glide-mount
         data-options='@json($items)'
         data-value="{{ $value }}"
         data-placeholder="{{ $placeholder }}"
         data-label="{{ $label }}"
         data-size="{{ $size }}"
         @if($menuWidth) data-menu-width="{{ $menuWidth }}" @endif
         @if($searchable) data-searchable="1" data-search-placeholder="{{ $searchPlaceholder ?: __('Search...') }}" @endif
         @if($tags) data-tags="1" @endif
         @if($autosubmit) data-autosubmit="1" @endif
         @if($full) data-full="1" @endif
         @if($required) data-required="1" data-required-message="{{ __('This field is required.') }}" @endif></div>
    @if($required || $error)
        <p class="glide-select-error mt-1 text-sm text-red-600" @if(!$error) hidden @endif>{{ $error ?? __('This field is required.') }}</p>
    @endif
    @once
        @vite('resources/js/glide-select.jsx')
    @endonce
    <noscript>
        <select name="{{ $name }}" @if($required) required @endif class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            @foreach($items as $item)
                <option value="{{ $item['value'] }}" {{ (string) $value === (string) $item['value'] ? 'selected' : '' }}>{{ $item['label'] }}</option>
            @endforeach
        </select>
    </noscript>
</div>
