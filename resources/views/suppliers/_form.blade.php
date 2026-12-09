@php
    $supplier = $supplier ?? null;
    $inputClass = 'h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary placeholder:text-content-tertiary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200';
    $labelClass = 'mb-1 block text-sm font-medium text-content-secondary';
    $errorClass = 'mt-1 text-xs text-red-500';
@endphp

<div class="space-y-6">
    <section class="space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300" aria-hidden="true">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21"/>
                </svg>
            </span>
            <h2 class="text-sm font-semibold text-content-primary">{{ __('Supplier Details') }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="supplier-name" class="{{ $labelClass }}">{{ __('Supplier Name') }} <span class="text-red-500">*</span></label>
                <input id="supplier-name" type="text" name="name" required value="{{ old('name', $supplier->name ?? '') }}"
                       class="{{ $inputClass }}">
                @error('name') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="supplier-code" class="{{ $labelClass }}">{{ __('Supplier Code') }}</label>
                <input id="supplier-code" type="text" name="code" value="{{ old('code', $supplier->code ?? '') }}" placeholder="{{ __('e.g. SUP-001') }}"
                       class="{{ $inputClass }}">
                @error('code') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="space-y-4 border-t border-slate-100 pt-6 dark:border-slate-700/60">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300" aria-hidden="true">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.09-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/>
                </svg>
            </span>
            <h2 class="text-sm font-semibold text-content-primary">{{ __('Contact Information') }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label for="supplier-contact" class="{{ $labelClass }}">{{ __('Contact Person') }}</label>
                <input id="supplier-contact" type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person ?? '') }}"
                       class="{{ $inputClass }}">
                @error('contact_person') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="supplier-phone" class="{{ $labelClass }}">{{ __('Phone') }}</label>
                <input id="supplier-phone" type="text" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}"
                       class="{{ $inputClass }}">
                @error('phone') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="supplier-email" class="{{ $labelClass }}">{{ __('Email') }}</label>
                <input id="supplier-email" type="email" name="email" value="{{ old('email', $supplier->email ?? '') }}"
                       class="{{ $inputClass }}">
                @error('email') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="space-y-4 border-t border-slate-100 pt-6 dark:border-slate-700/60">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300" aria-hidden="true">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                </svg>
            </span>
            <h2 class="text-sm font-semibold text-content-primary">{{ __('Address & Notes') }}</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="supplier-address" class="{{ $labelClass }}">{{ __('Address') }}</label>
                <textarea id="supplier-address" name="address" rows="4"
                          class="w-full rounded-xl border-slate-300 text-sm text-content-primary placeholder:text-content-tertiary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">{{ old('address', $supplier->address ?? '') }}</textarea>
                @error('address') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="supplier-notes" class="{{ $labelClass }}">{{ __('Notes') }}</label>
                <textarea id="supplier-notes" name="notes" rows="4"
                          class="w-full rounded-xl border-slate-300 text-sm text-content-primary placeholder:text-content-tertiary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">{{ old('notes', $supplier->notes ?? '') }}</textarea>
                @error('notes') <p class="{{ $errorClass }}">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>
</div>
