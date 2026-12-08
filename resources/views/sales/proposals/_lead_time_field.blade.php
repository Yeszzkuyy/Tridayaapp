@php
    $leadTimePresets = ['Ready Stock', 'Ready Limited', 'Ready Stock Running', 'Indent'];
    $leadTimeRaw = trim((string) ($value ?? ''));

    if (in_array($leadTimeRaw, $leadTimePresets, true)) {
        $leadTimePreset = $leadTimeRaw;
        $leadTimeCustom = '';
    } elseif (stripos($leadTimeRaw, 'Indent') === 0) {
        $leadTimePreset = 'Indent';
        $leadTimeCustom = trim(substr($leadTimeRaw, 6));
    } elseif ($leadTimeRaw !== '') {
        $leadTimePreset = 'Custom';
        $leadTimeCustom = $leadTimeRaw;
    } else {
        $leadTimePreset = 'Ready Stock';
        $leadTimeCustom = '';
    }
@endphp

<div x-data="{
        preset: @js($leadTimePreset),
        custom: @js($leadTimeCustom)
    }"
    class="{{ $wrapperClass ?? 'mt-2 grid grid-cols-12 gap-2' }}">
    <div class="{{ $fieldClass ?? 'col-span-12 md:col-span-4' }}">
        <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Lead Time / Estimated') }}</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <select x-model="preset"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                @foreach($leadTimePresets as $preset)
                    <option value="{{ $preset }}">{{ $preset }}</option>
                @endforeach
                <option value="Custom">{{ __('Custom') }}</option>
            </select>
            <input type="text" x-model="custom" x-show="preset === 'Indent' || preset === 'Custom'" x-cloak
                   maxlength="100" placeholder="{{ __('e.g. Indent 2-3 Weeks') }}"
                   class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <input type="hidden" name="{{ $name }}" value="{{ $leadTimeRaw }}"
               :value="preset === 'Indent' ? ('Indent' + (custom ? ' ' + custom : '')) : (preset === 'Custom' ? custom : preset)">
    </div>
</div>
