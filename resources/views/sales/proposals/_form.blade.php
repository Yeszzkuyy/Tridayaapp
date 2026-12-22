@php
    $itemsRequired = $itemsRequired ?? true;
    $retailMode = $retailMode ?? false;
    $lead = $lead ?? null;
    $leadTask = $leadTask ?? null;
    $proposal = $proposal ?? null;
    $prefillItems = $prefillItems ?? [];
    $quotationCustomers = collect($customers ?? []);
    $prefillCustomer = $lead?->customer;
    if (! $prefillCustomer && ! empty($selectedCustomerId ?? null)) {
        $prefillCustomer = $quotationCustomers->firstWhere('id', (int) $selectedCustomerId);
    }
    if (! $prefillCustomer && old('customer_id')) {
        $prefillCustomer = $quotationCustomers->firstWhere('id', (int) old('customer_id'));
    }
    $prefillContactPhone = $proposal?->contact_phone
        ?? \App\Support\QuotationContactPrefill::phone($prefillCustomer);
    $quotationProjectDescription = $proposal?->project_description
        ?? ($prefillDescription ?? \App\Support\QuotationProjectDescriptionPrefill::forLead($lead, $leadTask));
    $customerPrefillData = $quotationCustomers->map(function ($customer) {
        $contacts = $customer->relationLoaded('contacts')
            ? $customer->contacts
            : $customer->contacts()->orderByDesc('is_primary')->orderBy('id')->get();
        $preferredContact = $contacts->firstWhere('is_primary', true) ?? $contacts->first();

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'address' => $customer->billingAddress(),
            'phone' => $customer->phone,
            'whatsapp' => $customer->whatsapp,
            'company_phone' => $customer->phone,
            'company_whatsapp' => $customer->whatsapp,
            'pic_phone' => $preferredContact?->phone,
            'pic_whatsapp' => $preferredContact?->whatsapp,
            'project_description' => \App\Support\QuotationProjectDescriptionPrefill::forCustomer($customer),
            'contacts' => $contacts->map(fn ($contact) => [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'whatsapp' => $contact->whatsapp,
                'pic_phone' => $contact->phone,
                'pic_whatsapp' => $contact->whatsapp,
                'is_primary' => (bool) $contact->is_primary,
            ])->values()->all(),
        ];
    })->values();
    $defaultMargin = isset($proposal)
        ? ($proposal->default_margin_percent ?? \App\Models\AppSetting::defaultMarginPercent())
        : \App\Models\AppSetting::defaultMarginPercent();
    $taxRateValue = isset($proposal)
        ? ($proposal->tax_rate ?? ($proposal->netSales() > 0
            ? round(((float) $proposal->tax / $proposal->netSales()) * 100, 2)
            : \App\Models\AppSetting::vatRate()))
        : \App\Models\AppSetting::vatRate();
    $isRetailValue = (bool) old('is_retail', $proposal?->is_retail
        ?? (($leadTask?->opportunity_type === 'retail' || $lead?->opportunity_type === 'retail') ? true : ($retailMode ? true : false)));
    $companyOptions = array_keys(config('companies'));
    $letterheadValue = old('letterhead_pt', $proposal?->letterhead_pt ?? $proposal?->company_code ?? $lead?->pt_group ?? $lead?->customer?->pt_group ?? 'WANI');
    $salesOwnerValue = old('sales_owner_id',
        $proposal->sales_owner_id
        ?? ($isRetailValue
            ? ($leadTask?->assigned_to ?? $lead?->assigned_to)
            : $lead?->assigned_to)
        ?? auth()->id());
    $paymentTermsTextValue = old('payment_terms_text', $proposal->payment_terms_text ?? 'TT in Advance');
    $optionDefault = \App\Support\QuotationOptionLabel::localizedKey('Opsi 1');
    $productLabel = \App\Support\QuotationHeader::productColumnLabel($letterheadValue);
    $itemCodePrefix = \App\Support\QuotationHeader::itemCodePrefix($letterheadValue);
    $fileNameYear = (int) ($proposal?->quotation_year ?: $proposal?->proposal_date?->year ?: now()->year);
    $fileNameFixedSequence = $proposal && (int) $proposal->sequence_number > 0
        ? (int) $proposal->sequence_number
        : null;
    $fileNameOwnerIds = collect($salesOwners ?? [])
        ->pluck('id')
        ->push($salesOwnerValue)
        ->filter(fn ($id) => $id !== null && $id !== '')
        ->unique()
        ->values()
        ->all();
    $fileNameSequenceMap = app(\App\Services\QuotationNumberService::class)
        ->nextSequenceMap($fileNameOwnerIds, $companyOptions, $fileNameYear);
    if ($proposal) {
        $defaultCustomFileName = \App\Support\QuotationSheetPayload::defaultFileNameForProposal($proposal);
    } else {
        $initialRows = old('items', $prefillItems ?? []);
        $initialRows = is_array($initialRows) ? $initialRows : [];
        $initialRow = collect($initialRows)
            ->first(fn ($row) => is_array($row) && ($row['item_category'] ?? 'product') !== 'installation')
            ?: collect($initialRows)->first();
        $initialProduct = \App\Support\QuotationSheetPayload::firstLine(
            (string) ($initialRow['description'] ?? $initialRow['product_name'] ?? ''),
        );
        $initialCustomer = \App\Support\QuotationSheetPayload::firstLine(
            (string) old('customer', $prefillCustomer?->name ?? ''),
        );
        $initialSequence = $fileNameSequenceMap[(string) $salesOwnerValue][$letterheadValue]
            ?? app(\App\Services\QuotationNumberService::class)->nextSequence(
                $letterheadValue,
                $fileNameYear,
                (int) $salesOwnerValue,
            );
        $defaultCustomFileName = \App\Support\QuotationSheetPayload::defaultFileName(
            $initialSequence,
            $initialProduct,
            $initialCustomer,
        );
    }
    $customFileNameValue = old('custom_file_name', $proposal?->custom_file_name ?: $defaultCustomFileName);
    $customFileNameIsAuto = trim((string) $customFileNameValue) === ''
        || trim((string) $customFileNameValue) === trim((string) $defaultCustomFileName);
@endphp
<div class="space-y-5">
    @if($lead ?? null)
        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Quotation Date') }} <span class="text-rose-500">*</span></label>
            <input type="date" name="proposal_date" required value="{{ old('proposal_date', isset($proposal) ? $proposal->proposal_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            @error('proposal_date') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Valid Until') }}</label>
            <input type="date" name="valid_until" value="{{ old('valid_until', isset($proposal) ? $proposal->valid_until?->format('Y-m-d') : '') }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            @error('valid_until') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Quotation Type') }}</label>
            <div class="mb-2 flex flex-wrap gap-1.5">
                <span id="proposal-type-retail-badge" class="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">RETAIL</span>
                <span id="proposal-type-project-badge" class="rounded-full bg-sky-500/10 px-2.5 py-0.5 text-xs font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">PROJEK</span>
            </div>
            <x-glide-select name="is_retail" size="field"
                :options="[['value' => '1', 'label' => 'RETAIL'], ['value' => '0', 'label' => 'PROJEK']]"
                :value="$isRetailValue ? '1' : '0'" />
            <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Prefilled from the lead/task. You can change it manually.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Customer') }} <span class="text-rose-500">*</span></label>
            @if($retailMode && ! ($lead ?? null))
                <input type="hidden" name="customer_id" id="proposal-customer-id" value="{{ old('customer_id', $proposal->lead?->customer_id ?? '') }}">
                <input type="text" name="customer" id="proposal-customer-name" required maxlength="255"
                       value="{{ old('customer', $proposal->customer ?? '') }}"
                       placeholder="{{ __('Customer / company name') }}"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <input type="text" id="proposal-customer-search" autocomplete="off" placeholder="{{ __('Search existing customer...') }}"
                       class="mt-2 w-full rounded-xl border-slate-300 text-xs focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <div id="proposal-customer-results" class="relative z-10 hidden max-h-48 overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-600 dark:bg-slate-800"></div>
                @error('customer') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            @else
                <input type="text" name="customer" required maxlength="255"
                       value="{{ old('customer', $proposal->customer ?? $lead?->customer?->name ?? '') }}"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            @endif
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Sales Owner') }}</label>
            @if(!empty($salesOwners ?? null))
                <x-glide-select name="sales_owner_id" size="field" searchable :empty="false"
                    :search-placeholder="__('Search sales...')"
                    :options="$salesOwners->map(fn ($user) => ['value' => (string) $user->id, 'label' => $user->name])->all()"
                    :value="(string) $salesOwnerValue" />
                <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Prefilled with you or the lead owner. You can change it; the number follows the Sales x PT mapping.') }}</p>
            @else
                <input type="text" readonly value="{{ $lead?->assignee?->name ?? ($proposal ? $proposal->ownerUser()?->name : null) ?? auth()->user()->name }}"
                       class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-500 dark:border-slate-600 dark:bg-slate-900/50">
                <input type="hidden" name="sales_owner_id" value="{{ $salesOwnerValue }}">
            @endif
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Company / Kop') }} <span class="text-rose-500">*</span></label>
            <x-glide-select name="letterhead_pt" size="field"
                :options="collect($companyOptions)->map(fn ($code) => ['value' => $code, 'label' => $code.' - '.config('companies.'.$code.'.name')])->all()"
                :value="$letterheadValue" />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Default Margin (%)') }}</label>
            <input id="proposal-default-margin" type="number" name="default_margin_percent" min="0" max="999" step="0.01" value="{{ old('default_margin_percent', $defaultMargin) }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Inherited by new items. Existing items keep their own margin.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Address') }}</label>
            <div class="flex items-start gap-2">
                <textarea id="proposal-customer-address" name="customer_address" rows="2" maxlength="2000"
                          class="w-full flex-1 rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ old('customer_address', $proposal->customer_address ?? $lead?->customer?->billingAddress()) }}</textarea>
                <x-maps-open-button input="proposal-customer-address" title="{{ __('Lihat di Maps') }}" />
            </div>
            <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Lihat di Maps membuka alamat customer di Google Maps.') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Contact') }}</label>
                <input type="text" name="contact_name" maxlength="255" value="{{ old('contact_name', $proposal->contact_name ?? $lead?->customer?->picName()) }}"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Phone') }}</label>
                <input type="text" name="contact_phone" maxlength="50" value="{{ old('contact_phone', $prefillContactPhone) }}"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('E-mail') }}</label>
                <input type="email" name="contact_email" maxlength="255" value="{{ old('contact_email', $proposal->contact_email ?? $lead?->customer?->picEmail()) }}"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                @error('contact_email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div>
        <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Project Description') }} <span class="text-rose-500">*</span></label>
        <textarea id="proposal-project-description" name="project_description" rows="2" maxlength="3000" required
                  data-retail-placeholder="{{ __('Contoh: Rittal for PT Aqua Klaten') }}"
                  data-project-placeholder="{{ __('Nama Proyek / Lokasi') }}"
                  placeholder="{{ $isRetailValue ? __('Contoh: Rittal for PT Aqua Klaten') : __('Nama Proyek / Lokasi') }}"
                  class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ old('project_description', $quotationProjectDescription) }}</textarea>
        <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Fill a short description so the quotation is easy to trace.') }}</p>
        @error('project_description') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="proposal-custom-file-name" class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Nama File / Tab Spreadsheet') }}</label>
        <input type="text" id="proposal-custom-file-name" name="custom_file_name" maxlength="150"
               value="{{ $customFileNameValue }}"
               data-auto="{{ $customFileNameIsAuto ? '1' : '0' }}"
               class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Terisi otomatis dari nomor urut, produk utama, dan nama customer. Bisa diedit manual sebelum disimpan.') }}</p>
        @error('custom_file_name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
    </div>

    {{-- Payment dikunci TT in Advance; hanya ongkir & diskon global yang bisa diatur. --}}
    <div class="space-y-4 rounded-2xl border border-slate-200 p-4 dark:border-slate-600">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-semibold text-[var(--text-primary)]">{{ __('Payment') }}</h3>
                <p class="text-xs text-[var(--text-tertiary)]">{{ __('Locked to TT in Advance on the PDF and Google Sheets.') }}</p>
            </div>
            <span class="rounded-full bg-accent-500/10 px-3 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">{{ \App\Support\QuotationHeader::PAYMENT }}</span>
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Warranty Terms') }}</label>
                <input type="text" name="warranty_terms" maxlength="255" value="{{ old('warranty_terms', $proposal->warranty_terms ?? '') }}"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Shipping Cost (Rp)') }}</label>
                <input type="number" id="proposal-shipping" name="shipping_cost" min="0" step="0.01" value="{{ old('shipping_cost', $proposal->shipping_cost ?? 0) }}"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Shown above Grand Total only when greater than 0.') }}</p>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Global Discount') }}</label>
                    <input type="number" id="proposal-global-discount" name="global_discount_value" min="0" step="0.01" value="{{ old('global_discount_value', $proposal->global_discount_value ?? 0) }}"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Type') }}</label>
                    <x-glide-select name="global_discount_type" size="field"
                        :options="[['value' => 'percent', 'label' => '%'], ['value' => 'amount', 'label' => 'Rp']]"
                        :value="old('global_discount_type', $proposal->global_discount_type ?? 'amount')" />
                </div>
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <div>
                <label class="text-sm font-semibold text-[var(--text-primary)]">{{ __('Quotation Items') }} @if($itemsRequired)<span class="text-rose-500">*</span>@endif</label>
                <p class="text-xs text-[var(--text-tertiary)]">{{ __('Disc column sits between Price and Total Price.') }}</p>
            </div>
        </div>

        <div class="relative mb-3">
            <input type="text" id="proposal-catalog-search" autocomplete="off" placeholder="{{ __('Search catalog...') }}"
                    role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="proposal-catalog-results"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            <div id="proposal-catalog-results" role="listbox" aria-label="{{ __('Products') }}"
                    style="max-height: 18rem;"
                    class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-y-auto overscroll-contain rounded-xl border border-[var(--card-border)] bg-[var(--card-bg)] shadow-lg"></div>
        </div>

        @php
            $optionGroups = collect(old('items', ! empty($prefillItems) ? $prefillItems : (isset($proposal) ? $proposal->items->mapWithKeys(fn ($i, $key) => [$key => [
                'item_id' => $i->id,
                'product_id' => $i->product_id,
                'product_price_log_id' => $i->product_price_log_id,
                'item_code' => $i->item_code,
                'description' => $i->description,
                'service_duration_months' => $i->service_duration_months,
                'scope_of_supply' => $i->scope_of_supply,
                'lead_time' => $i->lead_time,
                'section' => $i->section,
                'option_group' => $i->option_group ?: $optionDefault,
                'option_label' => $i->option_label,
                'item_category' => $i->item_category ?: 'product',
                'product_image_path' => $i->product_image_path,
                'quantity' => $i->quantity,
                'unit' => $i->unit,
                'unit_price' => $i->unit_price,
                'unit_cost' => $i->unit_cost,
                'buying_price' => $i->buying_price ?: $i->unit_cost,
                'buying_price_tax_mode' => $i->buying_price_tax_mode ?: 'exclude',
                'margin_percent' => $i->margin_percent ?? $i->target_margin_percent ?? $defaultMargin,
                'roundup_step' => $i->roundup_step ?? -5,
                'stock_status' => $i->stock_status,
                'stock_eta' => $i->stock_eta,
                'warranty_info' => $i->warranty_info,
                'discount_type' => $i->discount_type ?: 'amount',
                'discount_value' => $i->discount_value ?: $i->discount,
            ]])->all() : [])));
            if ($optionGroups->isEmpty()) {
                $optionGroups = [[
                    'product_id' => null, 'product_price_log_id' => null, 'item_code' => null, 'description' => '', 'service_duration_months' => null, 'scope_of_supply' => null,
                    'lead_time' => null, 'section' => 'MATERIAL', 'option_group' => $optionDefault, 'option_label' => '', 'item_category' => 'product',
                    'product_image_path' => null, 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0, 'unit_cost' => null,
                    'buying_price' => 0, 'buying_price_tax_mode' => 'exclude', 'margin_percent' => $defaultMargin,
                    'roundup_step' => -5, 'stock_status' => null, 'stock_eta' => null, 'warranty_info' => null,
                    'discount_type' => 'amount', 'discount_value' => 0,
                ]];
            }
            $optionGroups = collect($optionGroups)->map(function ($row) {
                $row = is_array($row) ? $row : [];
                $row['option_group'] = trim((string) ($row['option_group'] ?? '')) ?: $optionDefault;
                $row['option_label'] = trim((string) ($row['option_label'] ?? ''));

                return $row;
            });
            $groups = $optionGroups->pluck('option_group')->filter()->unique()->values();
            if ($groups->isEmpty()) { $groups = collect([$optionDefault]); }
            $oldOptionLabels = old('option_labels', []);
            if (! is_array($oldOptionLabels)) { $oldOptionLabels = []; }
            $optionBlocksData = $groups->map(function ($groupName) use ($optionGroups, $oldOptionLabels, $optionDefault) {
                $rows = $optionGroups->filter(fn ($row) => ($row['option_group'] ?: $optionDefault) === $groupName);
                $label = trim((string) ($rows->first(fn ($row) => filled($row['option_label'] ?? null))['option_label'] ?? ''));
                if (array_key_exists($groupName, $oldOptionLabels)) {
                    $label = trim((string) $oldOptionLabels[$groupName]);
                }

                return ['key' => $groupName, 'label' => $label, 'rows' => $rows];
            })->values();
            $historyByProduct = \App\Models\ProductPriceLog::with('supplier')
                ->where('price_type', 'cost')
                ->whereIn('product_id', $optionGroups->pluck('product_id')->filter()->unique())
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('product_id');
            $prefillTaxRate = (float) old('tax_rate', $taxRateValue);
            $prefillGlobalType = old('global_discount_type', $proposal->global_discount_type ?? 'amount');
            $prefillGlobalValue = (float) old('global_discount_value', $proposal->global_discount_value ?? 0);
            $prefillShipping = max(0, (float) old('shipping_cost', $proposal->shipping_cost ?? 0));
            $blockSubtotals = [];
            $totalOptionSubtotal = 0.0;
            foreach ($optionBlocksData as $block) {
                $sum = 0.0;
                foreach ($block['rows'] as $row) {
                    $discType = in_array(($row['discount_type'] ?? 'amount'), ['percent', 'amount'], true) ? $row['discount_type'] : 'amount';
                    $discValue = (float) ($row['discount_value'] ?? $row['discount'] ?? 0);
                    $sum += \App\Support\QuotationCalculator::lineTotal(
                        (float) ($row['quantity'] ?? 0),
                        (float) ($row['unit_price'] ?? 0),
                        $discType,
                        $discValue,
                    );
                }
                $blockSubtotals[$block['key']] = round($sum, 2);
                $totalOptionSubtotal += $sum;
            }
            $totalOptionSubtotal = round($totalOptionSubtotal, 2);
            $prefillGlobalDiscount = \App\Support\QuotationCalculator::globalDiscountAmount(
                $totalOptionSubtotal,
                $prefillGlobalType,
                $prefillGlobalValue,
            );
        @endphp

        <div id="proposal-options" class="space-y-4">
            @foreach($optionBlocksData as $block)
                @php
                    $optionKey = $block['key'];
                    $optionLabel = $block['label'];
                    $optionDisplay = \App\Support\QuotationOptionLabel::display($optionKey, $optionLabel);
                    $blockSubtotal = $blockSubtotals[$optionKey] ?? 0.0;
                    $share = $totalOptionSubtotal > 0 ? $blockSubtotal / $totalOptionSubtotal : 0.0;
                    $blockDiscount = round($prefillGlobalDiscount * $share, 2);
                    $blockNet = round($blockSubtotal - $blockDiscount, 2);
                    $blockTax = round($blockNet * ($prefillTaxRate / 100), 2);
                    $blockShipping = round($prefillShipping * $share, 2);
                    $blockGrand = round($blockNet + $blockTax + $blockShipping, 2);
                @endphp
                <div class="proposal-option-block rounded-2xl border border-slate-200 bg-white/70 p-4 dark:border-slate-700 dark:bg-slate-800/40" data-option-group="{{ $optionKey }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-700">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="proposal-option-title inline-flex items-center rounded-full bg-accent-500/10 px-3 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">{{ $optionDisplay }}</span>
                            <input type="text" name="option_labels[{{ $optionKey }}]" data-option-label-input
                                   value="{{ $optionLabel }}" maxlength="255"
                                   placeholder="{{ __('Option name (optional), e.g. Paket Standar') }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
                        </div>
                        <div class="flex items-center gap-2">
                            <x-icon-button icon="add" label="{{ __('Add Item') }}" title="{{ __('Add Item') }}" type="button" onclick="proposalAddRowForOption(this)" />
                            <button type="button" title="{{ __('Delete Option') }}" data-remove-option
                                    data-confirm="Apakah Anda yakin menghapus opsi ini?"
                                    data-confirm-cancel="Batal"
                                    data-confirm-label="Ya"
                                    data-confirm-tone="danger"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-rose-200 bg-white text-rose-600 transition-all hover:bg-rose-600 hover:text-white active:scale-95 dark:border-slate-700 dark:bg-slate-800">
                                <x-icon name="trash" class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" />
                            </button>
                        </div>
                    </div>

                    <div class="proposal-option-items mt-3 space-y-3" data-option-items="{{ $optionKey }}">
                        @foreach($block['rows'] as $i => $row)
                            @php $rowIsInstallation = ($row['item_category'] ?? 'product') === 'installation'; @endphp
                            @include('sales.proposals._item_row', [
                                'i' => $i,
                                'displayNumber' => $loop->iteration,
                                'row' => array_merge($row, ['option_group' => $optionKey, 'option_label' => $optionLabel]),
                                'groups' => collect([$optionKey]),
                                'priceHistory' => $historyByProduct[$row['product_id']] ?? collect(),
                                'itemsRequired' => $itemsRequired,
                                'defaultMargin' => $defaultMargin,
                                'productLabel' => $rowIsInstallation ? __('Service Code') : $productLabel,
                                'itemCodePrefix' => $rowIsInstallation ? 'VAS-INST-' : $itemCodePrefix,
                            ])
                        @endforeach
                    </div>

                    <div class="proposal-option-summary mt-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-700/40" data-option-summary="{{ $optionKey }}">
                        <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Subtotal') }} {{ $optionDisplay }}</span><span class="tabular-nums font-semibold" data-option-subtotal="{{ $optionKey }}">Rp {{ number_format($blockSubtotal, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Discount') }} {{ $optionDisplay }}</span><span class="tabular-nums font-semibold" data-option-discount="{{ $optionKey }}">Rp {{ number_format($blockDiscount, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('VAT') }} {{ $optionDisplay }}</span><span class="tabular-nums font-semibold" data-option-tax="{{ $optionKey }}">Rp {{ number_format($blockTax, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between text-[var(--text-secondary)] {{ $blockShipping > 0 ? '' : 'hidden' }}" data-option-shipping-row="{{ $optionKey }}"><span>{{ __('Shipping') }} {{ $optionDisplay }}</span><span class="tabular-nums font-semibold" data-option-shipping="{{ $optionKey }}">Rp {{ number_format($blockShipping, 0, ',', '.') }}</span></p>
                        <p class="mt-2 flex justify-between border-t border-slate-200 pt-2 font-bold text-[var(--text-primary)] dark:border-slate-600"><span>{{ __('Grand Total') }} {{ $optionDisplay }}</span><span class="tabular-nums" data-option-grand-total="{{ $optionKey }}">Rp {{ number_format($blockGrand, 0, ',', '.') }}</span></p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex justify-start">
            <x-icon-button icon="add" label="{{ __('Add Option') }}" title="{{ __('Add Quotation Option') }}" type="button" onclick="proposalAddOption()" />
        </div>

        @error('items') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
        @error('option_labels') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror

        {{-- Installation / Professional Services --}}
        <div class="mt-4 rounded-2xl border border-slate-200 p-4 dark:border-slate-600">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <label class="flex items-center gap-2 text-sm font-semibold text-[var(--text-primary)]">
                        <input type="hidden" name="include_installation" value="0">
                        <input type="checkbox" id="proposal-include-installation" name="include_installation" value="1"
                               @checked(old('include_installation', $proposal->include_installation ?? false))
                               class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                        {{ __('Include Installation Service') }}
                    </label>
                    <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Quotation may contain products only, installation only, or both plus optional shipping.') }}</p>
                </div>
                <x-icon-button icon="add" label="{{ __('Add Installation') }}" title="{{ __('Add Installation Item') }}" type="button" onclick="proposalAddInstallationRow()" />
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('VAT Rate (%)') }}</label>
            <input type="number" id="proposal-tax-rate" name="tax_rate" min="0" max="100" step="0.01" value="{{ old('tax_rate', $taxRateValue) }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Calculated from net sales before VAT and shipping.') }}</p>
        </div>
        <div class="flex items-end justify-end">
            <div class="w-full text-sm space-y-1 rounded-xl bg-slate-50 p-3 dark:bg-slate-700/40 md:w-80">
                <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Subtotal') }}</span><span id="proposal-prev-subtotal">Rp 0</span></p>
                <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Discount') }}</span><span id="proposal-prev-discount">Rp 0</span></p>
                <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('VAT') }}</span><span id="proposal-prev-tax">Rp 0</span></p>
                <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Shipping') }}</span><span id="proposal-prev-shipping">Rp 0</span></p>
                <p class="flex justify-between font-bold text-[var(--text-primary)]"><span>{{ __('Grand Total') }}</span><span id="proposal-prev-total">Rp 0</span></p>
                <p class="text-xs text-[var(--text-tertiary)]">{{ __('Auto estimate, recalculated on server.') }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Notes') }}</label>
            <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ old('notes', $proposal->notes ?? $prefillNotes ?? '') }}</textarea>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Internal Notes') }} <span class="text-xs text-[var(--text-tertiary)]">({{ __('not shown on customer preview') }})</span></label>
            <textarea name="internal_notes" rows="2" class="w-full rounded-xl border-amber-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-amber-700 dark:bg-slate-800">{{ old('internal_notes', $proposal->internal_notes ?? '') }}</textarea>
        </div>
    </div>
</div>

<template id="proposal-row-template">
    @include('sales.proposals._item_row', [
        'i' => '__INDEX__',
        'row' => [
            'product_id' => null, 'product_price_log_id' => null, 'item_code' => null, 'description' => '', 'service_duration_months' => null, 'scope_of_supply' => null,
            'lead_time' => null, 'section' => 'MATERIAL', 'option_group' => $optionDefault, 'item_category' => 'product',
            'product_image_path' => null, 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0, 'unit_cost' => null,
            'buying_price' => 0, 'buying_price_tax_mode' => 'exclude', 'margin_percent' => $defaultMargin,
            'roundup_step' => -5, 'stock_status' => null, 'stock_eta' => null, 'warranty_info' => null,
            'discount_type' => 'amount', 'discount_value' => 0,
        ],
        'groups' => $groups,
        'priceHistory' => collect(),
        'itemsRequired' => $itemsRequired,
        'defaultMargin' => $defaultMargin,
        'productLabel' => $productLabel,
        'itemCodePrefix' => $itemCodePrefix,
    ])
</template>

<template id="proposal-option-template">
    <div class="proposal-option-block rounded-2xl border border-slate-200 bg-white/70 p-4 dark:border-slate-700 dark:bg-slate-800/40" data-option-group="__OPTION__">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-700">
            <div class="flex flex-wrap items-center gap-2">
                <span class="proposal-option-title inline-flex items-center rounded-full bg-accent-500/10 px-3 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">__OPTION_DISPLAY__</span>
                <input type="text" name="option_labels[__OPTION__]" data-option-label-input value="" maxlength="255"
                       placeholder="{{ __('Option name (optional), e.g. Paket Standar') }}"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
            </div>
            <div class="flex items-center gap-2">
                <x-icon-button icon="add" label="{{ __('Add Item') }}" title="{{ __('Add Item') }}" type="button" onclick="proposalAddRowForOption(this)" />
                <button type="button" title="{{ __('Delete Option') }}" data-remove-option
                        data-confirm="Apakah Anda yakin menghapus opsi ini?"
                        data-confirm-cancel="Batal"
                        data-confirm-label="Ya"
                        data-confirm-tone="danger"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-rose-200 bg-white text-rose-600 transition-all hover:bg-rose-600 hover:text-white active:scale-95 dark:border-slate-700 dark:bg-slate-800">
                    <x-icon name="trash" class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" />
                </button>
            </div>
        </div>
        <div class="proposal-option-items mt-3 space-y-3" data-option-items="__OPTION__"></div>
        <div class="proposal-option-summary mt-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-700/40" data-option-summary="__OPTION__">
            <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Subtotal') }} __OPTION_DISPLAY__</span><span class="tabular-nums font-semibold" data-option-subtotal="__OPTION__">Rp 0</span></p>
            <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('Discount') }} __OPTION_DISPLAY__</span><span class="tabular-nums font-semibold" data-option-discount="__OPTION__">Rp 0</span></p>
            <p class="flex justify-between text-[var(--text-secondary)]"><span>{{ __('VAT') }} __OPTION_DISPLAY__</span><span class="tabular-nums font-semibold" data-option-tax="__OPTION__">Rp 0</span></p>
            <p class="flex justify-between text-[var(--text-secondary)] hidden" data-option-shipping-row="__OPTION__"><span>{{ __('Shipping') }} __OPTION_DISPLAY__</span><span class="tabular-nums font-semibold" data-option-shipping="__OPTION__">Rp 0</span></p>
            <p class="mt-2 flex justify-between border-t border-slate-200 pt-2 font-bold text-[var(--text-primary)] dark:border-slate-600"><span>{{ __('Grand Total') }} __OPTION_DISPLAY__</span><span class="tabular-nums" data-option-grand-total="__OPTION__">Rp 0</span></p>
        </div>
    </div>
</template>

<script>
let proposalRowIdx = {{ count($optionGroups) + 1000 }};
const proposalFmt = new Intl.NumberFormat('id-ID');
const proposalItemsRequired = {{ $itemsRequired ? 'true' : 'false' }};
let proposalDefaultMargin = parseFloat(document.getElementById('proposal-default-margin')?.value || 0) || 0;
const proposalCodePrefixes = @json(\App\Support\QuotationHeader::ITEM_CODE_PREFIXES);
const proposalProductLabels = @json(\App\Support\QuotationHeader::PRODUCT_COLUMN_LABELS);
const proposalInstallationPrefix = 'VAS-INST-';
const proposalOptionWord = @json(__('Opsi'));
const proposalOptionMinWarning = @json(__('Minimal harus ada 1 opsi dalam quotation.'));
const proposalFixedSequence = @json($fileNameFixedSequence);
const proposalSequenceMap = @json($fileNameSequenceMap);
const proposalFileNameFallback = @json((int) ($fileNameSequenceMap[(string) $salesOwnerValue][$letterheadValue] ?? 1));
const proposalQuotationWord = @json(__('Quotation'));
const proposalUnitOptions = @json(\App\Models\ProposalItem::UNIT_OPTIONS);
let proposalActiveOptionGroup = null;
let proposalCustomFileNameInput = document.getElementById('proposal-custom-file-name');
let proposalFileNameAuto = proposalCustomFileNameInput
    ? proposalCustomFileNameInput.dataset.auto !== '0'
    : true;

function proposalPadSequence(value) {
    const n = parseInt(value, 10);
    return String(Number.isFinite(n) && n > 0 ? n : 1).padStart(3, '0');
}

function proposalSanitizeFileNamePart(value, limit) {
    const lines = String(value || '').replace(/\r\n?/g, '\n').split('\n');
    let text = '';
    for (let i = 0; i < lines.length; i++) {
        const line = lines[i].trim();
        if (line !== '') { text = line; break; }
    }
    text = text.replace(/[\\/:*?"\[\]]/g, ' ');
    text = text.replace(/[\u0000-\u001F\u007F]+/g, ' ');
    text = text.replace(/\s+/g, ' ').trim();
    text = text.replace(/^[\s-]+|[\s-]+$/g, '');
    if (limit && text.length > limit) {
        text = Array.from(text).slice(0, limit).join('');
    }
    return text;
}

function proposalCurrentFileNameSequence() {
    if (proposalFixedSequence) return proposalPadSequence(proposalFixedSequence);
    const owner = String(document.querySelector('[name="sales_owner_id"]')?.value || '');
    const pt = String(document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
    const seq = proposalSequenceMap?.[owner]?.[pt] ?? proposalFileNameFallback;
    return proposalPadSequence(seq);
}

function proposalDefaultFileName() {
    const firstRow = document.querySelector('.proposal-row');
    const description = firstRow?.querySelector('textarea[name$="[description]"], input[name$="[description]"]')?.value || '';
    const product = proposalSanitizeFileNamePart(description, 40) || proposalQuotationWord;
    const customer = proposalSanitizeFileNamePart(document.querySelector('input[name="customer"]')?.value || '', 50);
    return [proposalCurrentFileNameSequence(), product, customer].filter(Boolean).join(' - ').slice(0, 100);
}

function proposalRefreshDefaultFileName() {
    if (!proposalCustomFileNameInput || !proposalFileNameAuto) return;
    const next = proposalDefaultFileName();
    if (proposalCustomFileNameInput.value !== next) {
        proposalCustomFileNameInput.value = next;
    }
}

if (proposalCustomFileNameInput) {
    proposalCustomFileNameInput.addEventListener('input', function () {
        proposalFileNameAuto = false;
        proposalCustomFileNameInput.dataset.auto = '0';
    });
}

document.addEventListener('input', function (event) {
    if (!event.target?.matches) return;
    if (event.target.matches('input[name="customer"], textarea[name$="[description]"], input[name$="[description]"]')) {
        proposalRefreshDefaultFileName();
    }
});

document.addEventListener('change', function (event) {
    if (!event.target?.matches) return;
    if (event.target.matches('input[name="sales_owner_id"], select[name="sales_owner_id"], input[name="letterhead_pt"], select[name="letterhead_pt"]')) {
        proposalRefreshDefaultFileName();
    }
});

function proposalOptionDisplayName(group) {
    const match = String(group || '').trim().match(/^(?:Opsi|Option)\s+(\d+)$/i);
    return match ? (proposalOptionWord + ' ' + match[1]) : String(group || '');
}

function proposalOptionBlocks() {
    return Array.from(document.querySelectorAll('.proposal-option-block'));
}

function proposalOptionBlockFor(group) {
    return proposalOptionBlocks().find(function (block) { return block.dataset.optionGroup === group; }) || null;
}

function proposalDefaultOptionBlock() {
    return (proposalActiveOptionGroup && proposalOptionBlockFor(proposalActiveOptionGroup)) || proposalOptionBlocks()[0] || null;
}

function proposalRowIsInstallation(row) {
    const select = row?.querySelector('select[name$="[item_category]"]');
    return select ? select.value === 'installation' : false;
}

function proposalItemContainers() {
    return Array.from(document.querySelectorAll('.proposal-option-items'));
}

function proposalRenumberRows() {
    let globalIndex = 0;
    proposalOptionBlocks().forEach(function (block) {
        let localNumber = 0;
        block.querySelectorAll('.proposal-row').forEach(function (row) {
            const index = globalIndex++;
            row.dataset.index = index;
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/^items\[[^\]]+\]/, 'items[' + index + ']');
            });
            localNumber++;
            const number = row.querySelector('.proposal-row-number');
            if (number) number.textContent = localNumber;
        });
    });
    // Baris template sebelum blok opsi dibuat (jika ada) tetap diindeks unik.
    document.querySelectorAll('.proposal-row').forEach(function (row) {
        if (row.closest('.proposal-option-block')) return;
        const index = globalIndex++;
        row.dataset.index = index;
        row.querySelectorAll('[name]').forEach(function (field) {
            field.name = field.name.replace(/^items\[[^\]]+\]/, 'items[' + index + ']');
        });
    });
}

function proposalAutoGrowDescription(field) {
    if (!field || field.tagName !== 'TEXTAREA') return;
    field.style.height = 'auto';
    field.style.height = Math.max(field.scrollHeight, 84) + 'px';
}

function proposalCurrentPrefix() {
    const pt = (document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
    return proposalCodePrefixes[pt] || proposalCodePrefixes.WANI;
}

function proposalToggleServiceDuration() {
    const isNti = String(document.querySelector('[name="letterhead_pt"]')?.value || '').toUpperCase() === 'NTI';
    document.querySelectorAll('[data-service-duration-field]').forEach(function (field) {
        field.classList.toggle('hidden', !isNti);
        const input = field.querySelector('input[name$="[service_duration_months]"]');
        if (input) input.disabled = !isNti;
    });
}

function proposalApplyItemCodePrefix(prefix) {
    const pt = (document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
    const label = proposalProductLabels[pt] || proposalProductLabels.WANI;
    document.querySelectorAll('[data-item-code-label]').forEach(function (el) {
        const row = el.closest('.proposal-row');
        el.textContent = row && proposalRowIsInstallation(row) ? @json(__('Service Code')) : label;
    });
    document.querySelectorAll('[data-item-code]').forEach(function (input) {
        const row = input.closest('.proposal-row');
        if (row && proposalRowIsInstallation(row)) {
            input.dataset.codePrefix = proposalInstallationPrefix;
            return;
        }
        let value = (input.value || '').trim();
        Object.values(proposalCodePrefixes).concat([proposalInstallationPrefix]).forEach(function (oldPrefix) {
            if (value.toUpperCase().startsWith(oldPrefix.toUpperCase())) {
                value = value.slice(oldPrefix.length);
            }
        });
        value = value.replace(/^[-\s]+/, '');
        input.dataset.codePrefix = prefix;
        input.value = value === '' ? '' : prefix + value;
    });
}

function proposalVatRate() {
    return parseFloat(document.getElementById('proposal-tax-rate')?.value || 0) || 0;
}

function proposalRoundUp(value, step) {
    const s = parseInt(step, 10);
    if (!s) return Math.round(value * 100) / 100;
    const factor = Math.pow(10, Math.abs(s));
    return Math.ceil(value / factor) * factor;
}

function proposalNetBuying(row) {
    const buying = parseFloat(row.querySelector('input[name$="[buying_price]"]')?.value || 0) || 0;
    const mode = row.querySelector('select[name$="[buying_price_tax_mode]"]')?.value || 'exclude';
    if (mode !== 'include') return buying;
    // PPN pembelian mengikuti rumus baku 11%.
    return buying / 1.11;
}

function proposalApplyMargin(row) {
    if (!row) return;
    const cost = proposalNetBuying(row);
    const margin = parseFloat(row.querySelector('input[name$="[margin_percent]"]')?.value || 0) || 0;
    if (cost <= 0) return;
    const step = row.querySelector('select[name$="[roundup_step]"]')?.value || '0';
    const price = proposalRoundUp(cost * (1 + margin / 100), step);
    const input = row.querySelector('input[name$="[unit_price]"]');
    if (input) {
        input.value = price;
        input.dataset.auto = '1';
    }
}

function proposalRowDiscount(row) {
    const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value || 0) || 0;
    const price = parseFloat(row.querySelector('input[name$="[unit_price]"]')?.value || 0) || 0;
    const type = row.querySelector('select[name$="[discount_type]"]')?.value || 'percent';
    const value = parseFloat(row.querySelector('input[name$="[discount_value]"]')?.value || 0) || 0;
    const gross = Math.max(0, qty * price);
    const disc = type === 'percent' ? gross * Math.min(100, value) / 100 : value;
    return Math.min(gross, Math.max(0, disc));
}

function proposalRowTotal(row) {
    const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value || 0) || 0;
    const price = parseFloat(row.querySelector('input[name$="[unit_price]"]')?.value || 0) || 0;
    return Math.max(0, qty * price - proposalRowDiscount(row));
}

function proposalRowMarginLabel(row) {
    const label = row.querySelector('.proposal-row-margin');
    if (!label) return;
    const cost = proposalNetBuying(row);
    const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value || 0) || 0;
    const total = proposalRowTotal(row);
    if (cost <= 0 || qty <= 0 || total <= 0) { label.textContent = '{{ __('Margin') }}: -'; return; }
    const amount = total - cost * qty;
    const pct = amount / total * 100;
    label.textContent = '{{ __('Margin') }}: Rp ' + proposalFmt.format(Math.round(amount)) + ' (' + pct.toFixed(2) + '%)';
}

function proposalSyncOptionLabel(block) {
    if (!block) return;
    const labelInput = block.querySelector('[data-option-label-input]');
    const value = labelInput ? labelInput.value : '';
    block.querySelectorAll('input[name$="[option_label]"]').forEach(function (hidden) {
        hidden.value = value;
    });
}

function proposalRenumberOptions() {
    proposalOptionBlocks().forEach(function (block, index) {
        const oldGroup = block.dataset.optionGroup;
        const newGroup = proposalOptionWord + ' ' + (index + 1);
        const oldDisplay = proposalOptionDisplayName(oldGroup);
        const newDisplay = proposalOptionDisplayName(newGroup);
        block.dataset.optionGroup = newGroup;

        const title = block.querySelector('.proposal-option-title');
        if (title) title.textContent = newDisplay;

        const labelInput = block.querySelector('[data-option-label-input]');
        if (labelInput) labelInput.name = 'option_labels[' + newGroup + ']';

        const itemsContainer = block.querySelector('[data-option-items]');
        if (itemsContainer) itemsContainer.dataset.optionItems = newGroup;

        const summary = block.querySelector('[data-option-summary]');
        if (summary) {
            summary.dataset.optionSummary = newGroup;
            summary.querySelectorAll('[data-option-subtotal]').forEach(function (el) { el.dataset.optionSubtotal = newGroup; });
            summary.querySelectorAll('[data-option-discount]').forEach(function (el) { el.dataset.optionDiscount = newGroup; });
            summary.querySelectorAll('[data-option-tax]').forEach(function (el) { el.dataset.optionTax = newGroup; });
            summary.querySelectorAll('[data-option-shipping]').forEach(function (el) { el.dataset.optionShipping = newGroup; });
            summary.querySelectorAll('[data-option-grand-total]').forEach(function (el) { el.dataset.optionGrandTotal = newGroup; });
            summary.querySelectorAll('[data-option-shipping-row]').forEach(function (el) { el.dataset.optionShippingRow = newGroup; });
            summary.querySelectorAll('span').forEach(function (span) {
                if (oldDisplay && span.textContent.includes(oldDisplay)) {
                    span.textContent = span.textContent.split(oldDisplay).join(newDisplay);
                }
            });
        }

        block.querySelectorAll('.proposal-row select[name$="[option_group]"]').forEach(function (select) {
            select.innerHTML = '';
            const option = document.createElement('option');
            option.value = newGroup;
            option.textContent = newDisplay;
            select.appendChild(option);
            select.value = newGroup;
        });
    });
}

function proposalBindOptionBlock(block) {
    if (!block || block.dataset.proposalOptionBound === '1') return;
    block.dataset.proposalOptionBound = '1';

    const labelInput = block.querySelector('[data-option-label-input]');
    labelInput?.addEventListener('input', function () {
        proposalSyncOptionLabel(block);
    });

    const activate = function () {
        proposalActiveOptionGroup = block.dataset.optionGroup;
    };
    block.addEventListener('click', activate);
    block.addEventListener('focusin', activate);

    block.querySelector('[data-remove-option]')?.addEventListener('click', function () {
        if (proposalOptionBlocks().length <= 1) {
            const message = proposalOptionMinWarning;
            if (typeof window.toast === 'function') {
                window.toast(message, false);
            } else if (typeof window.alert === 'function') {
                window.alert(message);
            }
            return;
        }
        block.remove();
        proposalRenumberOptions();
        proposalRenumberRows();
        proposalRecalc();
    });

    proposalSyncOptionLabel(block);
}

function proposalRecalc() {
    const blocks = proposalOptionBlocks();
    let subtotal = 0;
    const blockSubtotals = new Map();

    blocks.forEach(function (block) {
        let blockSubtotal = 0;
        block.querySelectorAll('.proposal-row').forEach(function (row) {
            const total = proposalRowTotal(row);
            blockSubtotal += total;
            subtotal += total;
            const label = row.querySelector('.proposal-row-total');
            if (label) label.textContent = 'Rp ' + proposalFmt.format(Math.round(total));
            proposalRowMarginLabel(row);
        });
        blockSubtotal = Math.max(0, Math.round(blockSubtotal * 100) / 100);
        blockSubtotals.set(block, blockSubtotal);
    });

    subtotal = Math.max(0, Math.round(subtotal * 100) / 100);
    const gType = document.querySelector('[name="global_discount_type"]')?.value || 'amount';
    const gValue = parseFloat(document.getElementById('proposal-global-discount')?.value || 0) || 0;
    const discount = Math.min(subtotal, gType === 'percent' ? subtotal * Math.min(100, gValue) / 100 : gValue);
    const rate = proposalVatRate();
    const tax = Math.max(0, (subtotal - discount) * rate / 100);
    const shipping = parseFloat(document.getElementById('proposal-shipping')?.value || 0) || 0;
    const grand = Math.max(0, subtotal - discount + tax + shipping);

    const setGlobal = function (id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = 'Rp ' + proposalFmt.format(Math.round(value));
    };
    setGlobal('proposal-prev-subtotal', subtotal);
    setGlobal('proposal-prev-discount', discount);
    setGlobal('proposal-prev-tax', tax);
    setGlobal('proposal-prev-shipping', shipping);
    setGlobal('proposal-prev-total', grand);

    blocks.forEach(function (block) {
        const blockSubtotal = blockSubtotals.get(block) || 0;
        const share = subtotal > 0 ? blockSubtotal / subtotal : 0;
        const blockDiscount = Math.round(discount * share * 100) / 100;
        const net = Math.round((blockSubtotal - blockDiscount) * 100) / 100;
        const blockTax = Math.round(net * rate / 100 * 100) / 100;
        const blockShipping = Math.round(shipping * share * 100) / 100;
        const blockGrand = Math.round((net + blockTax + blockShipping) * 100) / 100;

        const setBlock = function (selector, value) {
            const el = block.querySelector(selector);
            if (el) el.textContent = 'Rp ' + proposalFmt.format(Math.round(value));
        };
        setBlock('[data-option-subtotal]', blockSubtotal);
        setBlock('[data-option-discount]', blockDiscount);
        setBlock('[data-option-tax]', blockTax);
        setBlock('[data-option-shipping]', blockShipping);
        setBlock('[data-option-grand-total]', blockGrand);

        const shippingRow = block.querySelector('[data-option-shipping-row]');
        if (shippingRow) shippingRow.classList.toggle('hidden', blockShipping <= 0);
    });

    proposalRefreshDefaultFileName();
}

function proposalAddOption() {
    const blocks = proposalOptionBlocks();
    let n = blocks.length + 1;
    const existing = new Set(blocks.map(function (block) { return block.dataset.optionGroup; }));
    while (existing.has(proposalOptionWord + ' ' + n)) n++;
    const group = proposalOptionWord + ' ' + n;
    const template = document.getElementById('proposal-option-template');
    const container = document.getElementById('proposal-options');
    if (!template || !container) return;

    const wrapper = document.createElement('div');
    const displayName = proposalOptionDisplayName(group);
    wrapper.innerHTML = template.innerHTML
        .split('__OPTION_DISPLAY__').join(displayName)
        .split('__OPTION__').join(group);
    const block = wrapper.querySelector('.proposal-option-block');
    if (!block) return;

    container.appendChild(block);
    proposalBindOptionBlock(block);
    proposalRenumberOptions();
    proposalActiveOptionGroup = block.dataset.optionGroup;
    proposalAddRow({ option_group: block.dataset.optionGroup }, block.querySelector('[data-option-items]'));
    block.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function proposalAddRowForOption(button) {
    const block = button?.closest?.('.proposal-option-block') || proposalDefaultOptionBlock();
    if (!block) return proposalAddRow();
    proposalActiveOptionGroup = block.dataset.optionGroup;
    const row = proposalAddRow({ option_group: block.dataset.optionGroup }, block.querySelector('[data-option-items]'));
    if (row) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return row;
}

function proposalMountGlideSelects(root) {
    if (!root || typeof window.__glideRemount !== 'function') return;
    root.querySelectorAll('.glide-select-root [data-glide-mount]:not([data-mounted])').forEach(function (node) {
        const hidden = node.closest('.glide-select-root')?.querySelector('input[type="hidden"]');
        const value = hidden ? hidden.value : (node.dataset.value || '');
        let options = [];
        try { options = JSON.parse(node.dataset.options || '[]'); } catch (e) {}
        window.__glideRemount(node, options, value);
    });
}

function proposalApplyUnitValue(row, value) {
    const input = row?.querySelector('input[name$="[unit]"]');
    if (!input) return;
    let unit = String(value || 'PCS').trim().toUpperCase();
    if (unit === '') unit = 'PCS';
    input.value = unit;
    const mount = input.closest('.glide-select-root')?.querySelector('[data-glide-mount]');
    if (!mount) return;
    mount.dataset.value = unit;
    let options = [];
    try { options = JSON.parse(mount.dataset.options || '[]'); } catch (e) {}
    if (!options.some(function (option) { return String(option.value).toUpperCase() === unit; })) {
        options.push({ value: unit, label: unit });
        mount.dataset.options = JSON.stringify(options);
    }
}

function proposalAddRow(prefill, container, codePrefix) {
    prefill = prefill || {};
    let targetBlock = container ? container.closest('.proposal-option-block') : null;
    if (!targetBlock && prefill.option_group) targetBlock = proposalOptionBlockFor(prefill.option_group);
    if (!targetBlock) targetBlock = proposalDefaultOptionBlock();
    const wrap = container || (targetBlock ? targetBlock.querySelector('[data-option-items]') : null);
    if (!wrap) return null;
    const group = targetBlock?.dataset.optionGroup || prefill.option_group || (proposalOptionWord + ' 1');
    let html = document.getElementById('proposal-row-template').innerHTML;
    const index = proposalRowIdx++;
    html = html.split('__INDEX__').join(index);
    const div = document.createElement('div');
    div.innerHTML = '<div class="proposal-row-wrap">' + html + '</div>';
    const row = div.querySelector('.proposal-row');
    wrap.appendChild(row);

    const optionSelect = row.querySelector('select[name$="[option_group]"]');
    if (optionSelect) {
        optionSelect.innerHTML = '';
        const option = document.createElement('option');
        option.value = group;
        option.textContent = proposalOptionDisplayName(group);
        optionSelect.appendChild(option);
        optionSelect.value = group;
    }
    const optionLabelInput = row.querySelector('input[name$="[option_label]"]');
    if (optionLabelInput) {
        optionLabelInput.value = targetBlock?.querySelector('[data-option-label-input]')?.value || '';
    }

    Object.keys(prefill).forEach(function (key) {
        const input = row.querySelector('[name="items[' + index + '][' + key + ']"]');
        if (input) {
            input.value = prefill[key];
        }
    });
    const unitInput = row.querySelector('input[name$="[unit]"]');
    proposalApplyUnitValue(row, unitInput ? unitInput.value : 'PCS');
    const codeInput = row.querySelector('[data-item-code]');
    if (codeInput) {
        const prefix = codePrefix || proposalCurrentPrefix();
        codeInput.dataset.codePrefix = prefix;
        if (!codeInput.value) codeInput.value = prefix;
    }
    if (prefill.price_history && prefill.price_history.length) {
        const picker = row.querySelector('.proposal-price-pick');
        if (picker) {
            picker.innerHTML = '<option value="">{{ __('Price history: pick an older price (optional)') }}</option>' + prefill.price_history.map(function (h) {
                return '<option value="' + (h.id || '') + '" data-price="' + (h.price || 0) + '" data-stock="' + (h.stock_status || '') + '" data-eta="' + (h.stock_eta || '') + '" data-warranty="' + (h.warranty_info || '') + '">' + (h.date || '') + ' - Rp ' + proposalFmt.format(Math.round(h.price || 0)) + '</option>';
            }).join('');
        }
    }
    proposalBindRow(row);
    proposalMountGlideSelects(row);
    row.querySelectorAll('[data-proposal-description]').forEach(proposalAutoGrowDescription);
    proposalRenumberRows();
    proposalToggleServiceDuration();
    proposalRecalc();
    return row;
}

function proposalBindRow(row) {
    row.querySelectorAll('input, select').forEach(function (field) {
        field.addEventListener('input', function () {
            if (field.name && field.name.endsWith('[unit_price]')) field.dataset.auto = '0';
            if (field.name && (field.name.endsWith('[margin_percent]') || field.name.endsWith('[buying_price]') || field.name.endsWith('[roundup_step]') || field.name.endsWith('[buying_price_tax_mode]'))) {
                const currentPrice = row.querySelector('input[name$="[unit_price]"]');
                if (!currentPrice || currentPrice.dataset.auto !== '0') proposalApplyMargin(row);
            }
            proposalRecalc();
        });
        field.addEventListener('change', function () {
            if (field.name && (field.name.endsWith('[margin_percent]') || field.name.endsWith('[buying_price]') || field.name.endsWith('[roundup_step]') || field.name.endsWith('[buying_price_tax_mode]'))) {
                proposalApplyMargin(row);
            }
            if (field.name && field.name.endsWith('[item_category]')) {
                proposalApplyItemCodePrefix(proposalCurrentPrefix());
            }
            proposalRecalc();
        });
    });
    const picker = row.querySelector('.proposal-price-pick');
    picker?.addEventListener('change', function () {
        const option = picker.selectedOptions[0];
        const price = parseFloat(option?.dataset.price || 0) || 0;
        if (price <= 0) return;
        const buying = row.querySelector('input[name$="[buying_price]"]');
        const unit = row.querySelector('input[name$="[unit_price]"]');
        const log = row.querySelector('input[name$="[product_price_log_id]"]');
        if (buying) buying.value = price;
        if (unit && (!unit.value || parseFloat(unit.value) === 0)) unit.value = price;
        if (log) log.value = picker.value;
        ['stock_status', 'stock_eta', 'warranty_info'].forEach(function (key) {
            const input = row.querySelector('input[name$="[items-' + key + ']"]');
        });
        proposalRecalc();
    });
    row.querySelector('[data-apply-margin]')?.addEventListener('click', function () {
        proposalApplyMargin(row);
        proposalRecalc();
    });
    row.querySelector('[data-remove-row]')?.addEventListener('click', function () {
        if (document.querySelectorAll('.proposal-row').length <= 1) {
            const message = 'Minimal harus ada 1 item dalam quotation.';
            if (typeof window.toast === 'function') {
                window.toast(message, false);
            } else if (typeof window.alert === 'function') {
                window.alert(message);
            }
            return;
        }
        row.remove();
        proposalRenumberRows();
        proposalRecalc();
    });
}

function proposalAddInstallationRow(prefill) {
    prefill = Object.assign({ item_category: 'installation', lead_time: '-', section: 'SERVICES' }, prefill || {});
    const block = proposalDefaultOptionBlock();
    if (!block) return null;
    if (!prefill.option_group) prefill.option_group = block.dataset.optionGroup;
    const row = proposalAddRow(prefill, block.querySelector('[data-option-items]'), proposalInstallationPrefix);
    const label = row?.querySelector('[data-item-code-label]');
    if (label) label.textContent = @json(__('Service Code'));
    if (row) {
        proposalSyncOptionLabel(block);
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return row;
}

document.querySelectorAll('[data-proposal-description]').forEach(proposalAutoGrowDescription);
document.addEventListener('input', function (event) {
    if (event.target && event.target.matches && event.target.matches('textarea[data-proposal-description]')) {
        proposalAutoGrowDescription(event.target);
    }
});
document.querySelectorAll('.proposal-option-block').forEach(proposalBindOptionBlock);
proposalRenumberOptions();
document.querySelectorAll('.proposal-row').forEach(proposalBindRow);
proposalRenumberRows();
proposalToggleServiceDuration();
proposalItemContainers().forEach(function (container) {
    container.addEventListener('input', function (event) {
        if (event.target.name && (event.target.name.endsWith('[margin_percent]') || event.target.name.endsWith('[buying_price]') || event.target.name.endsWith('[roundup_step]') || event.target.name.endsWith('[buying_price_tax_mode]'))) {
            const row = event.target.closest('.proposal-row');
            const price = row?.querySelector('input[name$="[unit_price]"]');
            if (price && price.dataset.auto !== '0') proposalApplyMargin(row);
        }
        proposalRecalc();
    });
    container.addEventListener('change', function (event) {
        proposalRecalc();
    });
});

document.querySelector('[name="letterhead_pt"]')?.addEventListener('change', function () {
    proposalApplyItemCodePrefix(proposalCurrentPrefix());
    proposalToggleServiceDuration();
});
document.getElementById('proposal-include-installation')?.addEventListener('change', function () {
    if (!this.checked) return;
    const block = proposalDefaultOptionBlock();
    if (block && !block.querySelector('.proposal-row')) {
        proposalAddInstallationRow();
    }
});
document.getElementById('proposal-shipping')?.addEventListener('input', proposalRecalc);
document.getElementById('proposal-global-discount')?.addEventListener('input', proposalRecalc);
document.getElementById('proposal-tax-rate')?.addEventListener('input', proposalRecalc);
document.querySelector('[name="global_discount_type"]')?.addEventListener('change', proposalRecalc);
document.getElementById('proposal-default-margin')?.addEventListener('input', function () {
    proposalDefaultMargin = parseFloat(this.value || 0) || 0;
});

// Picker katalog: fokus/klik buka daftar per merk, cari real-time, pilih isi baris.
(function () {
    const input = document.getElementById('proposal-catalog-search');
    const box = document.getElementById('proposal-catalog-results');
    if (!input || !box) return;

    const pickerUrl = '{{ route('products.picker') }}';
    const unbrandedLabel = @json(__('Lainnya / Unbranded'));
    const emptyLabel = @json(__('Produk tidak ditemukan'));
    const loadingLabel = @json(__('Loading...'));
    let products = [];
    let loaded = false;
    let loading = false;
    let suppressFocusOpen = false;

    function escapeCatalogHtml(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function openCatalog() {
        renderCatalog();
        box.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
    }

    function closeCatalog() {
        box.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
    }

    function filteredCatalog() {
        const query = input.value.trim().toLowerCase();
        if (!query) return products.slice();
        return products.filter(function (p) {
            return [p.name, p.sku, p.model, p.brand].some(function (value) {
                return String(value || '').toLowerCase().indexOf(query) !== -1;
            });
        });
    }

    function groupedCatalog(items) {
        const groups = {};
        items.forEach(function (p) {
            const rawBrand = String(p.brand || '').trim();
            const key = rawBrand === '' ? '__unbranded__' : rawBrand.toLowerCase();
            if (!groups[key]) {
                groups[key] = {
                    label: rawBrand === '' ? unbrandedLabel : rawBrand,
                    isUnbranded: rawBrand === '',
                    items: [],
                };
            }
            groups[key].items.push(p);
        });
        return Object.keys(groups).map(function (key) { return groups[key]; }).sort(function (a, b) {
            if (a.isUnbranded !== b.isUnbranded) return a.isUnbranded ? 1 : -1;
            return a.label.localeCompare(b.label, 'id', { sensitivity: 'base' });
        }).map(function (group) {
            group.items.sort(function (a, b) {
                return String(a.name || '').localeCompare(String(b.name || ''), 'id', { sensitivity: 'base' });
            });
            return group;
        });
    }

    function renderCatalog() {
        if (!loaded) {
            box.innerHTML = '<p class="px-4 py-3 text-sm text-[var(--text-tertiary)]">' + escapeCatalogHtml(loadingLabel) + '</p>';
            loadCatalog();
            return;
        }
        const rows = filteredCatalog();
        if (!rows.length) {
            box.innerHTML = '<p class="px-4 py-3 text-sm text-[var(--text-tertiary)]" role="status">' + escapeCatalogHtml(emptyLabel) + '</p>';
            return;
        }
        let html = '';
        groupedCatalog(rows).forEach(function (group) {
            html += '<div class="sticky top-0 z-10 flex items-center justify-between gap-2 border-b border-[var(--card-border)] bg-[var(--menu-hover-bg)] px-3 py-2" role="presentation">' +
                '<span class="text-xs font-semibold tracking-wide text-[var(--text-secondary)]">' + escapeCatalogHtml(group.label) + '</span>' +
                '<span class="inline-flex min-w-6 items-center justify-center rounded-full border border-[var(--card-border)] bg-[var(--card-bg)] px-2 py-0.5 text-xs font-semibold text-[var(--text-secondary)]">' + group.items.length + '</span>' +
                '</div>';
            group.items.forEach(function (p) {
                html += '<button type="button" role="option" data-p="' + encodeURIComponent(JSON.stringify(p)) + '" class="proposal-pick block w-full border-b border-[var(--card-border)] p-3 text-left transition-colors last:border-0 hover:bg-[var(--menu-hover-bg)] focus-visible:bg-[var(--menu-hover-bg)] focus-visible:outline-none">' +
                    '<span class="block text-sm font-medium text-[var(--text-primary)]">' + escapeCatalogHtml(p.name) + '</span>' +
                    '<span class="block text-xs text-[var(--text-tertiary)]">' + escapeCatalogHtml(p.sku || '-') + ' • Rp ' + proposalFmt.format(Math.round(Number(p.default_price) || 0)) + ' /' + escapeCatalogHtml(p.unit || '-') + '</span>' +
                    '</button>';
            });
        });
        box.innerHTML = html;
    }

    function loadCatalog() {
        if (loading || loaded) return;
        loading = true;
        fetch(pickerUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (r) {
                if (!r.ok) throw new Error('catalog');
                return r.json();
            })
            .then(function (items) {
                products = Array.isArray(items) ? items : [];
                loaded = true;
                loading = false;
                if (!box.classList.contains('hidden')) renderCatalog();
            })
            .catch(function () {
                loading = false;
                loaded = false;
                if (!box.classList.contains('hidden')) {
                    box.innerHTML = '<p class="px-4 py-3 text-sm text-[var(--text-tertiary)]" role="status">' + escapeCatalogHtml(emptyLabel) + '</p>';
                }
            });
    }

    input.addEventListener('focus', function () {
        if (suppressFocusOpen) return;
        openCatalog();
    });
    input.addEventListener('click', openCatalog);
    input.addEventListener('input', openCatalog);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeCatalog();
    });

    box.addEventListener('click', function (e) {
        const btn = e.target.closest('.proposal-pick');
        if (!btn) return;
        const p = JSON.parse(decodeURIComponent(btn.dataset.p));
        const latest = (p.price_history || [])[0] || null;
        const row = proposalAddRow({
            product_id: p.id,
            description: p.name,
            quantity: 1,
            unit: p.unit,
            unit_price: p.default_price,
            buying_price: latest ? latest.price : null,
            product_price_log_id: latest ? latest.id : '',
            margin_percent: proposalDefaultMargin,
        });
        if (row && p.price_history) {
            const picker = row.querySelector('.proposal-price-pick');
            if (picker) {
                picker.innerHTML = '<option value="">{{ __('Price history: pick an older price (optional)') }}</option>' + p.price_history.map(function (h) {
                    return '<option value="' + (h.id || '') + '" data-price="' + (h.price || 0) + '">' + (h.date || '') + ' - Rp ' + proposalFmt.format(Math.round(h.price || 0)) + (h.supplier ? ' (' + h.supplier + ')' : '') + '</option>';
                }).join('');
            }
        }
        input.value = '';
        suppressFocusOpen = true;
        input.focus();
        suppressFocusOpen = false;
        closeCatalog();
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#proposal-catalog-search') && !e.target.closest('#proposal-catalog-results')) closeCatalog();
    });
})();

// Prefill nomor Phone Create Quotation: WhatsApp PIC → Telepon Kantor Customer, default "-".
function proposalNormalizePhone(value) {
    if (value === null || value === undefined) return '';
    const normalized = String(value).trim();
    return (normalized === '' || normalized === '-') ? '' : normalized;
}

function proposalQuotationPhone(customer, contact) {
    customer = customer || {};
    const contacts = Array.isArray(customer.contacts) ? customer.contacts : [];
    const selectedContact = contact || contacts.find(function (c) { return c.is_primary; }) || contacts[0] || null;
    const candidates = [
        selectedContact ? selectedContact.pic_whatsapp : customer.pic_whatsapp,
        selectedContact ? selectedContact.whatsapp : null,
        customer.company_phone,
        customer.phone,
    ];
    for (const candidate of candidates) {
        const value = proposalNormalizePhone(candidate);
        if (value !== '') return value;
    }
    return '-';
}

function proposalApplyQuotationPhone(customer, contact) {
    const input = document.querySelector('input[name="contact_phone"]');
    if (!input) return;
    input.value = proposalQuotationPhone(customer, contact);
}

function proposalApplyProjectDescription(data) {
    const textarea = document.getElementById('proposal-project-description')
        || document.querySelector('textarea[name="project_description"]');
    if (!textarea) return;
    const raw = data && data.project_description !== null && data.project_description !== undefined
        ? String(data.project_description).trim()
        : '';
    textarea.value = raw;
}

// Pencarian customer untuk mode retail.
(function () {
    const input = document.getElementById('proposal-customer-search');
    const box = document.getElementById('proposal-customer-results');
    const name = document.getElementById('proposal-customer-name');
    const id = document.getElementById('proposal-customer-id');
    if (!input || !box) return;
    const customers = @json($customerPrefillData);
    input.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        if (q.length < 1) { box.classList.add('hidden'); box.innerHTML = ''; return; }
        const matches = customers.filter(function (c) { return (c.name || '').toLowerCase().includes(q); }).slice(0, 12);
        box.innerHTML = matches.length
            ? matches.map(function (c) {
                return '<button type="button" data-customer="' + c.id + '" data-name="' + encodeURIComponent(c.name) + '" data-address="' + encodeURIComponent(c.address || '') + '" class="block w-full border-b border-slate-100 p-2 text-left text-sm hover:bg-slate-50 last:border-0 dark:border-slate-700 dark:hover:bg-slate-700/50">' + c.name + '</button>';
            }).join('')
            : '<p class="p-2 text-sm text-slate-400">{{ __('No customer found. Type the name manually.') }}</p>';
        box.classList.remove('hidden');
    });
    box.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-customer]');
        if (!btn) return;
        const customer = customers.find(function (c) { return String(c.id) === String(btn.dataset.customer); }) || null;
        if (id) id.value = btn.dataset.customer;
        if (name) name.value = decodeURIComponent(btn.dataset.name);
        const address = document.querySelector('textarea[name="customer_address"]');
        if (address) address.value = decodeURIComponent(btn.dataset.address || '');
        proposalApplyQuotationPhone(customer);
        proposalApplyProjectDescription(customer);
        proposalRefreshDefaultFileName();
        box.classList.add('hidden');
        box.innerHTML = '';
        input.value = '';
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#proposal-customer-search') && !e.target.closest('#proposal-customer-results')) box.classList.add('hidden');
    });
})();

// Jaga prefill Phone saat dropdown Customer/PIC yang tersedia diganti.
(function () {
    const customers = @json($customerPrefillData);
    const findCustomer = function (value) {
        return customers.find(function (c) { return String(c.id) === String(value); }) || null;
    };
    const resolveCurrentCustomer = function (contactSelect) {
        const customerSelect = document.querySelector('select[name="customer_id"], select[name="customer_id[]"]');
        const hiddenCustomerId = document.getElementById('proposal-customer-id');
        const customerId = customerSelect ? customerSelect.value : (hiddenCustomerId ? hiddenCustomerId.value : '');
        if (customerId) return findCustomer(customerId);
        if (contactSelect) {
            const option = contactSelect.selectedOptions && contactSelect.selectedOptions[0];
            if (option && option.dataset.customer) return findCustomer(option.dataset.customer);
        }
        return null;
    };
    document.querySelectorAll('select[name="customer_id"], select[name="contact_id"], select[name="pic_id"], select[name="customer_contact_id"]').forEach(function (select) {
        select.addEventListener('change', function () {
            const customer = resolveCurrentCustomer(select);
            let contact = null;
            if (select.value && customer && Array.isArray(customer.contacts)) {
                contact = customer.contacts.find(function (c) { return String(c.id) === String(select.value); }) || null;
            }
            proposalApplyQuotationPhone(customer, contact);
            proposalApplyProjectDescription(customer);
        });
    });
})();

proposalRecalc();
</script>
