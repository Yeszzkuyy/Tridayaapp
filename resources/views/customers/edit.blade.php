<x-app-layout>
    @php
        $routePrefix = $routePrefix ?? (request()->routeIs('inside-sales.*') ? 'inside-sales.customers.' : 'customers.');
        $contactRoutePrefix = $contactRoutePrefix ?? (request()->routeIs('inside-sales.*') ? 'inside-sales.customer-contacts.' : 'customer-contacts.');
        $picInput = old('contacts', old('pics', $customer->contacts->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'position' => $c->position,
            'phone' => $c->phone,
            'whatsapp' => $c->whatsapp,
            'email' => $c->email,
            'is_primary' => $c->is_primary,
        ])->all()));
        if (! is_array($picInput) || $picInput === []) {
            $picInput = [['id' => null, 'name' => '', 'position' => '', 'phone' => '', 'whatsapp' => '', 'email' => '', 'is_primary' => true]];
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
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-content-primary">
                {{ __('Edit Customer') }}
            </h1>
            <div class="sm:self-start">
                <x-back-button href="{{ route($routePrefix.'show', $customer) }}" />
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 w-full">
            <form action="{{ route($routePrefix.'update', $customer) }}" method="POST" enctype="multipart/form-data" data-loading-text="Saving…">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    {{-- Nama Perusahaan --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Company Name') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $customer->name) }}"
                               required
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Company Group --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Customers from Company') }} <span class="text-red-500">*</span>
                        </label>
                        @if(count($ptGroups) === 1)
                            {{-- Sales terkunci ke company-nya: PT tidak bisa dipindah --}}
                            <input type="hidden" name="pt_group" value="{{ old('pt_group', $customer->pt_group ?: $ptGroups[0]) }}">
                            <div class="flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-semibold text-content-secondary dark:border-slate-600 dark:bg-slate-900/40">
                                <x-icon name="building" class="h-4 w-4 text-content-tertiary" />
                                {{ old('pt_group', $customer->pt_group ?: $ptGroups[0]) }}
                            </div>
                            @error('pt_group') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        @else
                            <x-glide-select name="pt_group" :label="__('Customers from Company')" required
                                :options="collect($ptGroups)->all()"
                                :value="old('pt_group', $customer->pt_group ?? '')"
                                :placeholder="__('Pilih Company')" :error="$errors->first('pt_group')" />
                        @endif
                    </div>

                    {{-- Kategori jalur & Sales Owner internal --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Customer Source') }}</label>
                            <x-glide-select name="opportunity_type" size="field" :label="__('Customer Source')"
                                :options="$journeyTypes"
                                :value="old('opportunity_type', $customer->opportunity_type ?? 'project')"
                                :empty="false" :error="$errors->first('opportunity_type')" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-content-secondary mb-1">{{ __('Sales Owner') }}</label>
                            <x-glide-select name="sales_owner_id" size="field" :label="__('Sales Owner')"
                                :options="$ownerOptions"
                                :value="(string) old('sales_owner_id', $customer->sales_owner_id ?? $customer->created_by ?? auth()->id())"
                                :empty="false" :error="$errors->first('sales_owner_id')" />
                        </div>
                    </div>

                    {{-- Status Customer: prospek vs customer resmi --}}
                    @can('manage-sales')
                        <div>
                            <label for="status" class="block text-sm font-medium text-content-secondary mb-1">{{ __('Status') }}</label>
                            <select id="status" name="status"
                                    class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                @foreach(['lead' => __('Prospects'), 'deal' => __('Deal'), 'instalasi' => __('Installation'), 'selesai' => __('Completed')] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $customer->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endcan

                    {{-- Address --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Address') }}
                        </label>
                        <textarea name="address"
                                  rows="3"
                                  class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('address', $customer->address) }}</textarea>
                        @error('address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Billing & Shipping --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @can('view-customer-finance')
                        <div>
                            <label class="block text-sm font-medium text-content-secondary mb-1">
                                {{ __('Billing Address') }}
                            </label>
                            <textarea name="billing_address"
                                      rows="3"
                                      placeholder="{{ __('Leave empty to use the main address') }}"
                                      class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('billing_address', $customer->billing_address) }}</textarea>
                            @error('billing_address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                        @endcan
                        <div>
                            <label class="block text-sm font-medium text-content-secondary mb-1">
                                {{ __('Shipping Address') }}
                            </label>
                            <textarea name="shipping_address"
                                      rows="3"
                                      placeholder="{{ __('Leave empty to use the main address') }}"
                                      class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('shipping_address', $customer->shipping_address) }}</textarea>
                            @error('shipping_address') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Finance PIC --}}
                    @can('view-customer-finance')
                    <div class="rounded-xl border border-slate-200 dark:border-slate-600 p-4 space-y-3">
                        <div>
                            <p class="text-sm font-semibold text-content-secondary">{{ __('Finance PIC') }}</p>
                            <p class="text-xs text-content-secondary">{{ __('Contact person for invoices and billing follow-up.') }}</p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Name') }}</label>
                                <input type="text" name="finance_pic_name" value="{{ old('finance_pic_name', $customer->finance_pic_name) }}"
                                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                @error('finance_pic_name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Phone / WhatsApp') }}</label>
                                <input type="text" name="finance_pic_phone" value="{{ old('finance_pic_phone', $customer->finance_pic_phone) }}"
                                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                @error('finance_pic_phone') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-content-secondary mb-1">{{ __('Email') }}</label>
                                <input type="email" name="finance_pic_email" value="{{ old('finance_pic_email', $customer->finance_pic_email) }}"
                                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                                @error('finance_pic_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                    @endcan

                    {{-- Phone (perusahaan) --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Company Phone No.') }}
                        </label>
                        <input type="text"
                               name="phone"
                               value="{{ old('phone', $customer->phone) }}"
                               placeholder="{{ __('e.g. 021-1234-5678') }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @error('phone') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- WhatsApp (perusahaan) --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Company WhatsApp No.') }}
                        </label>
                        <input type="text"
                               name="whatsapp"
                               value="{{ old('whatsapp', $customer->whatsapp) }}"
                               placeholder="{{ __('e.g. 0812-3456-7890') }}"
                               inputmode="tel"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @error('whatsapp') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Email') }}
                        </label>
                        <input type="email"
                               name="email"
                               value="{{ old('email', $customer->email) }}"
                               class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                        @error('email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- NPWP --}}
                    @can('view-customer-finance')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-content-secondary mb-1">
                                {{ __('NPWP') }}
                            </label>
                            <input type="text"
                                   name="npwp"
                                   value="{{ old('npwp', $customer->npwp) }}"
                                   placeholder="{{ __('e.g. 01.234.567.8-901.234') }}"
                                   class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">
                            @error('npwp') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-content-secondary mb-1">
                                {{ __('NPWP Document') }}
                            </label>
                            @if($customer->npwp_document_path)
                                <p class="mb-1"><a href="{{ route('customers.npwp', $customer) }}" target="_blank" rel="noopener" class="text-sm text-indigo-600 hover:underline">{{ $customer->npwpDisplayName() }}</a></p>
                            @endif
                            <input type="file"
                                   name="npwp_document" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                                   class="w-full text-sm text-content-secondary file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('npwp_document') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    @endcan

                    {{-- Notes --}}
                    <div>
                        <label class="block text-sm font-medium text-content-secondary mb-1">
                            {{ __('Notes') }}
                        </label>
                        <textarea name="notes"
                                  rows="3"
                                  class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500">{{ old('notes', $customer->notes) }}</textarea>
                        @error('notes') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Daftar PIC --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-600 p-4 space-y-3"
                     x-data='{ rows: @json($picRows), deletedIds: [], addRow() { this.rows.push({ id: null, name: "", position: "", phone: "", whatsapp: "", email: "", is_primary: this.rows.length === 0 }); }, removeRow(i) { const row = this.rows[i]; if (row.id) this.deletedIds.push(row.id); this.rows.splice(i, 1); }, setPrimary(i) { this.rows.forEach((r, idx) => { r.is_primary = idx === i; }); } }'>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-content-secondary">{{ __('PIC / Customer Contacts List') }}</p>
                            <p class="text-xs text-content-tertiary">{{ __('Add or update customer PIC contacts.') }}</p>
                        </div>
                        <button type="button" @click="addRow()"
                                class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-content-secondary hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-700/40">
                            + {{ __('Add PIC') }}
                        </button>
                    </div>
                    <template x-for="id in deletedIds" :key="'del-' + id">
                        <input type="hidden" name="deleted_contact_ids[]" :value="id">
                    </template>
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
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row gap-3">
                    <a href="{{ route($routePrefix.'show', $customer) }}"
                       class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95 text-center">
                        {{ __('Cancel') }}
                        <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                    </a>
                    <button type="submit"
                            class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95">
                        {{ __('Update Customer') }}
                        <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>
