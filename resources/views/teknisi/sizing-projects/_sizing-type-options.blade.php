<fieldset>
    <legend class="mb-2 block text-sm font-medium text-content-secondary">
        {{ __('Sizing Type') }} <span class="text-red-600" aria-hidden="true">*</span>
    </legend>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach (\App\Models\SizingProject::SIZING_TYPES as $value => $label)
            <div class="min-w-0">
                <input
                    class="peer sr-only"
                    id="sizing_type_{{ $value }}"
                    type="radio"
                    name="sizing_type"
                    value="{{ $value }}"
                    required
                    @checked($selectedType === $value)
                    aria-describedby="sizing-type-error"
                >
                <label
                    for="sizing_type_{{ $value }}"
                    class="flex min-h-20 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-[var(--card-bg)] px-4 py-3 text-content-primary transition-all duration-200 hover:border-accent-400 hover:shadow-sm peer-checked:border-accent-600 peer-checked:bg-accent-50 peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-accent-500 peer-focus-visible:ring-offset-2 dark:border-slate-700 dark:peer-checked:bg-accent-500/10 dark:peer-focus-visible:ring-offset-slate-900"
                >
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300" aria-hidden="true">
                        @if ($value === 'electric')
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m13 2-3 8h7l-6 12 1-9H5l8-11Z" />
                            </svg>
                        @else
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="6" width="13" height="12" rx="2" />
                                <path d="m16 10 5-3v10l-5-3M7 10h5M7 14h3" />
                            </svg>
                        @endif
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">{{ __($label) }}</span>
                        <span class="mt-0.5 block text-xs text-content-tertiary">
                            {{ $value === 'electric' ? __('Electrical sizing') : __('Video conference sizing') }}
                        </span>
                    </span>
                </label>
            </div>
        @endforeach
    </div>
    <p id="sizing-type-error" class="mt-1 text-xs text-[var(--danger)]" role="alert">
        @error('sizing_type'){{ $message }}@enderror
    </p>
</fieldset>
