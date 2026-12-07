@props([
    'name' => 'work_type_id',
    'workTypes' => null,
    'value' => '',
    'required' => false,
    'label' => null,
    'id' => null,
])

@php
    $label ??= __('Technical Field');
    $id ??= $name;
    $workTypes = collect($workTypes);
    // Jangan paksa pilih bila admin belum punya bidang aktif sama sekali.
    $required = $required && $workTypes->isNotEmpty();
    $options = $workTypes->mapWithKeys(fn ($workType) => [$workType->id => $workType->name])->all();
@endphp

<div {{ $attributes }}>
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
        {{ $label }}
        @if($required)<span class="text-red-500" aria-hidden="true">*</span>@endif
    </label>

    <x-glide-select :name="$name" :id="$id" :label="$label" size="field" :options="$options" :value="$value"
                    :required="$required" :error="$errors->first($name)"
                    :empty-label="__('No technical field')"
                    searchable search-placeholder="{{ __('Search technical field...') }}" />
</div>
