<x-app-layout>
    @php
        $routePrefix = $routePrefix ?? (request()->routeIs('inside-sales.*') ? 'inside-sales.customers.' : 'customers.');
        $picInput = old('contacts', old('pics', []));
        if (! is_array($picInput) || $picInput === []) {
            $picInput = [['name' => '', 'position' => '', 'phone' => '', 'whatsapp' => '', 'email' => '', 'is_primary' => true]];
        }
        $picRows = collect(array_values($picInput))->map(fn ($row) => [
            'id' => $row['id'] ?? null,
            'name' => (string) ($row['name'] ?? ''),
            'position' => (string) ($row['position'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'whatsapp' => (string) ($row['whatsapp'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'is_primary' => filter_var($row['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ])->all();
        $journeyTypes = [
            ['value' => 'retail', 'label' => __('Retail (Inside Sales)')],
            ['value' => 'project', 'label' => __('Project (Sales)')],
        ];
        $ownerOptions = collect($salesOwners ?? [])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->all();
    @endphp
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-content-primary">
            {{ __('Add Customer') }}
        </h1>
        <div class="sm:self-start">
            <x-icon-button as="a" icon="back" size="lg" href="{{ route($routePrefix.'index') }}" title="{{ __('Back') }}" />
        </div>
    </div>

    <form action="{{ route($routePrefix.'store') }}" method="POST" enctype="multipart/form-data"
          data-loading-text="Saving…"
          class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-6 space-y-4 w-full">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Company Name') }} <span class="text-red-500">*</span>
            </label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required
                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="pt_group" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Customers from Company') }} <span class="text-red-500">*</span>
            </label>
            @if(count($ptGroups) === 1)
                {{-- Sales terkunci ke company-nya: PT tidak bisa dipindah --}}
                <input type="hidden" name="pt_group" value="{{ old('pt_group', $ptGroups[0]) }}">
                <div class="flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-semibold text-content-secondary dark:border-slate-600 dark:bg-slate-900/40">
                    <x-icon name="building" class="h-4 w-4 text-content-tertiary" />
                    {{ $ptGroups[0] }}
                </div>
                @error('pt_group') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            @else
                <x-glide-select name="pt_group" :label="__('Customers from Company')" required
                    :options="collect($ptGroups)->all()"
                    :value="old('pt_group', '')"
                    :placeholder="__('Pilih Company')" :error="$errors->first('pt_group')" />
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Customer Source') }}</label>
                <x-glide-select name="opportunity_type" size="field" :label="__('Customer Source')"
                    :options="$journeyTypes"
                    :value="old('opportunity_type', $defaultOpportunityType ?? 'project')"
                    :empty="false" :error="$errors->first('opportunity_type')" />
            </div>
            <div>
                <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Sales Owner') }}</label>
                <x-glide-select name="sales_owner_id" size="field" :label="__('Sales Owner')"
                    :options="$ownerOptions"
                    :value="(string) old('sales_owner_id', $defaultSalesOwnerId ?? auth()->id())"
                    :empty="false" :error="$errors->first('sales_owner_id')" />
            </div>
        </div>

        <div>
            <label for="address" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Address') }}
            </label>
            <textarea id="address" name="address" rows="3"
                      class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('address') }}</textarea>
            @error('address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Daftar PIC --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-600 p-4 space-y-3"
             x-data='{ rows: @json($picRows), addRow() { this.rows.push({ id: null, name: "", position: "", phone: "", whatsapp: "", email: "", is_primary: this.rows.length === 0 }); }, removeRow(i) { this.rows.splice(i, 1); }, setPrimary(i) { this.rows.forEach((r, idx) => { r.is_primary = idx === i; }); } }'>
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-content-secondary">{{ __('PIC / Customer Contacts List') }}</p>
                <button type="button" @click="addRow()"
                        class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-content-secondary hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-700/40">
                    + {{ __('Add PIC') }}
                </button>
            </div>
            <template x-for="(row, index) in rows" :key="index">
                <div class="rounded-xl border border-slate-200 p-3 space-y-3 dark:border-slate-600">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-content-tertiary" x-text="'PIC ' + (index + 1)"></p>
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-1.5 text-xs font-medium text-content-secondary">
                                <input type="checkbox" :name="`contacts[${index}][is_primary]`" value="1"
                                       x-model="row.is_primary" @change="setPrimary(index)"
                                       class="h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                                {{ __('Primary') }}
                            </label>
                            <button type="button" @click="removeRow(index)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-700"
                                    x-show="rows.length > 1">{{ __('Remove') }}</button>
                        </div>
                    </div>
                    <input type="hidden" :name="`contacts[${index}][id]`" x-model="row.id">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Name') }}</label>
                            <input type="text" :name="`contacts[${index}][name]`" x-model="row.name"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Position') }}</label>
                            <input type="text" :name="`contacts[${index}][position]`" x-model="row.position"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Phone') }}</label>
                            <input type="text" inputmode="tel" :name="`contacts[${index}][phone]`" x-model="row.phone"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('WhatsApp') }}</label>
                            <input type="text" inputmode="tel" :name="`contacts[${index}][whatsapp]`" x-model="row.whatsapp"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Email') }}</label>
                            <input type="email" :name="`contacts[${index}][email]`" x-model="row.email"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        </div>
                    </div>
                </div>
            </template>
            @error('contacts.*.name') <p class="text-red-500 text-sm">{{ $message }}</p> @enderror
            @if($errors->has('pics'))
                <p class="text-red-500 text-sm">{{ $errors->first('pics') }}</p>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @can('view-customer-finance')
            <div>
                <label for="billing_address" class="block text-sm font-medium text-content-secondary mb-1">
                    {{ __('Billing Address') }}
                </label>
                <textarea id="billing_address" name="billing_address" rows="3"
                          placeholder="{{ __('Leave empty to use the main address') }}"
                          class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('billing_address') }}</textarea>
                @error('billing_address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
            @endcan
            <div>
                <label for="shipping_address" class="block text-sm font-medium text-content-secondary mb-1">
                    {{ __('Shipping Address') }}
                </label>
                <textarea id="shipping_address" name="shipping_address" rows="3"
                          placeholder="{{ __('Leave empty to use the main address') }}"
                          class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('shipping_address') }}</textarea>
                @error('shipping_address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        @can('view-customer-finance')
        <div class="rounded-xl border border-slate-200 dark:border-slate-600 p-4 space-y-3">
            <div>
                <p class="text-sm font-semibold text-content-secondary">{{ __('Finance PIC') }}</p>
                <p class="text-xs text-content-secondary">{{ __('Contact person for invoices and billing follow-up.') }}</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="finance_pic_name" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Name') }}</label>
                    <input type="text" id="finance_pic_name" name="finance_pic_name" value="{{ old('finance_pic_name') }}"
                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @error('finance_pic_name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="finance_pic_phone" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Phone / WhatsApp') }}</label>
                    <input type="text" id="finance_pic_phone" name="finance_pic_phone" value="{{ old('finance_pic_phone') }}"
                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @error('finance_pic_phone') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="finance_pic_email" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Email') }}</label>
                    <input type="email" id="finance_pic_email" name="finance_pic_email" value="{{ old('finance_pic_email') }}"
                           class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                    @error('finance_pic_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
        @endcan

        <div>
            <label for="phone" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Company Phone No.') }}
            </label>
            <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                   placeholder="{{ __('e.g. 021-1234-5678') }}"
                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            @error('phone') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="whatsapp" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Company WhatsApp No.') }}
            </label>
            <input type="text" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}"
                   placeholder="{{ __('e.g. 0812-3456-7890') }}"
                   inputmode="tel"
                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            @error('whatsapp') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Email') }}
            </label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
            @error('email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        @can('view-customer-finance')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="npwp" class="block text-sm font-medium text-content-secondary mb-1">
                    {{ __('NPWP') }}
                </label>
                <input type="text" id="npwp" name="npwp" value="{{ old('npwp') }}" placeholder="{{ __('e.g. 01.234.567.8-901.234') }}"
                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                @error('npwp') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="npwp_document" class="block text-sm font-medium text-content-secondary mb-1">
                    {{ __('NPWP Document') }}
                </label>
                <input type="file" id="npwp_document" name="npwp_document" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                       class="w-full text-sm text-content-secondary file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                @error('npwp_document') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        @endcan

        <div>
            <label for="notes" class="block text-sm font-medium text-content-secondary mb-1">
                {{ __('Notes') }}
            </label>
            <textarea id="notes" name="notes" rows="3"
                      class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('notes') }}</textarea>
            @error('notes') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 border-t border-slate-200 dark:border-slate-600 pt-5">
            <a href="{{ route($routePrefix.'index') }}"
               class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95 text-center">
                {{ __('Cancel') }}
                <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
            </a>
            <button type="submit"
                    class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                {{ __('Save') }}
                <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
            </button>
        </div>
    </form>
</x-app-layout>
