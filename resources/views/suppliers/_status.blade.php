@php
    $supplier = $supplier ?? null;
@endphp

<div class="space-y-4">
    <h2 class="text-sm font-semibold text-content-primary">{{ __('Status') }}</h2>

    <label for="supplier-active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 transition-colors hover:border-accent-500 dark:border-slate-600 dark:bg-slate-900/40">
        <input id="supplier-active" type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $supplier->is_active ?? true))
               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
        <span class="min-w-0">
            <span class="block text-sm font-medium text-content-primary">{{ __('Active supplier') }}</span>
            <span class="mt-0.5 block text-xs text-content-tertiary">{{ __('Active suppliers can be selected in price requests and price history.') }}</span>
        </span>
    </label>

    <div class="space-y-2 border-t border-slate-100 pt-4 text-xs leading-relaxed text-content-tertiary dark:border-slate-700/60">
        <p>{{ __('Inactive suppliers stay in the list and their price history is kept.') }}</p>
        <p>{{ __('A supplier name can only be used once. Duplicate names are rejected when saving.') }}</p>
    </div>
</div>
