@php
    $itemsRequired = $itemsRequired ?? true;
    $retailMode = $retailMode ?? false;
    $lead = $lead ?? null;
    $leadTask = $leadTask ?? null;
    $proposal = $proposal ?? null;
    $prefillItems = $prefillItems ?? [];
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
    $letterheadValue = old('letterhead_pt', $proposal->letterhead_pt ?? $lead?->pt_group ?? $lead?->customer?->pt_group ?? 'WANI');
    $salesOwnerValue = old('sales_owner_id',
        $proposal->sales_owner_id
        ?? ($isRetailValue
            ? ($leadTask?->assigned_to ?? $lead?->assigned_to)
            : $lead?->assigned_to)
        ?? auth()->id());
    $paymentTermsTextValue = old('payment_terms_text', $proposal->payment_terms_text ?? 'TT in Advance');
    $optionDefault = 'Opsi 1';
    $productLabel = \App\Support\QuotationHeader::productColumnLabel($letterheadValue);
    $itemCodePrefix = \App\Support\QuotationHeader::itemCodePrefix($letterheadValue);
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
                <x-glide-select name="sales_owner_id" size="field"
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
                <input type="text" name="contact_phone" maxlength="50" value="{{ old('contact_phone', $proposal->contact_phone ?? $lead?->customer?->picPhone()) }}"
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
                  class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">{{ old('project_description', $proposal->project_description ?? ($prefillDescription ?? '')) }}</textarea>
        <p class="mt-1 text-xs text-[var(--text-tertiary)]">{{ __('Fill a short description so the quotation is easy to trace.') }}</p>
        @error('project_description') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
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
            <div class="flex items-center gap-2">
                <x-icon-button icon="add" label="{{ __('Add Option') }}" title="{{ __('Add Quotation Option') }}" type="button" onclick="proposalAddOption()" />
                <x-icon-button icon="add" label="{{ __('Add Item') }}" title="{{ __('Add Item') }}" type="button" onclick="proposalAddRow()" />
            </div>
        </div>

        <div class="relative mb-3">
            <input type="text" id="proposal-catalog-search" autocomplete="off" placeholder="{{ __('Search catalog...') }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
            <div id="proposal-catalog-results" class="absolute z-20 mt-1 hidden max-h-56 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-600 dark:bg-slate-800"></div>
        </div>

        <div id="proposal-items" class="space-y-3">
            @php
                $optionGroups = collect(old('items', ! empty($prefillItems) ? $prefillItems : (isset($proposal) ? $proposal->items->mapWithKeys(fn ($i, $key) => [$key => [
                    'item_id' => $i->id,
                    'product_id' => $i->product_id,
                    'product_price_log_id' => $i->product_price_log_id,
                    'item_code' => $i->item_code,
                    'description' => $i->description,
                    'scope_of_supply' => $i->scope_of_supply,
                    'lead_time' => $i->lead_time,
                    'section' => $i->section,
                    'option_group' => $i->option_group ?: 'Opsi 1',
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
                        'product_id' => null, 'product_price_log_id' => null, 'item_code' => null, 'description' => '', 'scope_of_supply' => null,
                        'lead_time' => null, 'section' => 'MATERIAL', 'option_group' => $optionDefault, 'item_category' => 'product',
                        'product_image_path' => null, 'quantity' => 1, 'unit' => 'pcs', 'unit_price' => 0, 'unit_cost' => null,
                        'buying_price' => 0, 'buying_price_tax_mode' => 'exclude', 'margin_percent' => $defaultMargin,
                        'roundup_step' => -5, 'stock_status' => null, 'stock_eta' => null, 'warranty_info' => null,
                        'discount_type' => 'amount', 'discount_value' => 0,
                    ]];
                }
                $groups = collect($optionGroups)->pluck('option_group')->filter()->unique()->values();
                if ($groups->isEmpty()) { $groups = collect([$optionDefault]); }
                $optionGroups = collect($optionGroups);
                $productRows = $optionGroups->filter(fn ($row) => ($row['item_category'] ?? 'product') !== 'installation')->values();
                $installationRows = $optionGroups->filter(fn ($row) => ($row['item_category'] ?? 'product') === 'installation')->values();
                $historyByProduct = \App\Models\ProductPriceLog::with('supplier')
                    ->where('price_type', 'cost')
                    ->whereIn('product_id', collect($optionGroups)->pluck('product_id')->filter()->unique())
                    ->orderByDesc('created_at')
                    ->get()
                    ->groupBy('product_id');
            @endphp
            @foreach($productRows as $i => $row)
                @include('sales.proposals._item_row', [
                    'i' => $i,
                    'row' => $row,
                    'groups' => $groups,
                    'priceHistory' => $historyByProduct[$row['product_id']] ?? collect(),
                    'itemsRequired' => $itemsRequired,
                    'defaultMargin' => $defaultMargin,
                    'productLabel' => $productLabel,
                    'itemCodePrefix' => $itemCodePrefix,
                ])
            @endforeach
        </div>
        @error('items') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
        <div id="proposal-option-summary" class="mt-3 space-y-1 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-700/40"></div>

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
            <div id="proposal-installation-items" class="mt-3 space-y-3">
                @foreach($installationRows as $i => $row)
                    @include('sales.proposals._item_row', [
                        'i' => $i,
                        'row' => $row,
                        'groups' => $groups,
                        'priceHistory' => $historyByProduct[$row['product_id']] ?? collect(),
                        'itemsRequired' => false,
                        'defaultMargin' => $defaultMargin,
                        'productLabel' => __('Service Code'),
                        'itemCodePrefix' => 'VAS-INST-',
                    ])
                @endforeach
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
            'product_id' => null, 'product_price_log_id' => null, 'item_code' => null, 'description' => '', 'scope_of_supply' => null,
            'lead_time' => null, 'section' => 'MATERIAL', 'option_group' => $optionDefault, 'item_category' => 'product',
            'product_image_path' => null, 'quantity' => 1, 'unit' => 'pcs', 'unit_price' => 0, 'unit_cost' => null,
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

<script>
let proposalRowIdx = {{ count($optionGroups) + 1000 }};
let proposalOptionNames = @json($groups->values());
const proposalFmt = new Intl.NumberFormat('id-ID');
const proposalItemsRequired = {{ $itemsRequired ? 'true' : 'false' }};
let proposalDefaultMargin = parseFloat(document.getElementById('proposal-default-margin')?.value || 0) || 0;
const proposalCodePrefixes = @json(\App\Support\QuotationHeader::ITEM_CODE_PREFIXES);
const proposalProductLabels = @json(\App\Support\QuotationHeader::PRODUCT_COLUMN_LABELS);
const proposalInstallationPrefix = 'VAS-INST-';

function proposalItemContainers() {
    return [document.getElementById('proposal-items'), document.getElementById('proposal-installation-items')].filter(Boolean);
}

function proposalCurrentPrefix() {
    const pt = (document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
    return proposalCodePrefixes[pt] || proposalCodePrefixes.WANI;
}

function proposalApplyItemCodePrefix(prefix) {
    const pt = (document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
    const label = proposalProductLabels[pt] || proposalProductLabels.WANI;
    document.querySelectorAll('[data-item-code-label]').forEach(function (el) {
        if (!el.closest('#proposal-installation-items')) el.textContent = label;
    });
    document.querySelectorAll('[data-item-code]').forEach(function (input) {
        if (input.closest('#proposal-installation-items')) {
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

function proposalRecalc() {
    let subtotal = 0;
    const byOption = {};
    document.querySelectorAll('.proposal-row').forEach(function (row) {
        const total = proposalRowTotal(row);
        subtotal += total;
        const label = row.querySelector('.proposal-row-total');
        if (label) label.textContent = 'Rp ' + proposalFmt.format(Math.round(total));
        proposalRowMarginLabel(row);
        const option = row.querySelector('select[name$="[option_group]"]')?.value || 'Opsi 1';
        byOption[option] = (byOption[option] || 0) + total;
    });
    subtotal = Math.max(0, subtotal);
    const gType = document.querySelector('[name="global_discount_type"]')?.value || 'amount';
    const gValue = parseFloat(document.getElementById('proposal-global-discount')?.value || 0) || 0;
    const discount = Math.min(subtotal, gType === 'percent' ? subtotal * Math.min(100, gValue) / 100 : gValue);
    const rate = proposalVatRate();
    const tax = Math.max(0, (subtotal - discount) * rate / 100);
    const shipping = parseFloat(document.getElementById('proposal-shipping')?.value || 0) || 0;
    const grand = Math.max(0, subtotal - discount + tax + shipping);
    document.getElementById('proposal-prev-subtotal').textContent = 'Rp ' + proposalFmt.format(Math.round(subtotal));
    document.getElementById('proposal-prev-discount').textContent = 'Rp ' + proposalFmt.format(Math.round(discount));
    document.getElementById('proposal-prev-tax').textContent = 'Rp ' + proposalFmt.format(Math.round(tax));
    document.getElementById('proposal-prev-shipping').textContent = 'Rp ' + proposalFmt.format(Math.round(shipping));
    document.getElementById('proposal-prev-total').textContent = 'Rp ' + proposalFmt.format(Math.round(grand));
    const summary = document.getElementById('proposal-option-summary');
    if (summary) {
        summary.innerHTML = Object.keys(byOption).map(function (name) {
            return '<p class="flex justify-between"><span class="font-medium text-slate-600 dark:text-slate-300">' + name + '</span><span class="tabular-nums font-semibold">Rp ' + proposalFmt.format(Math.round(byOption[name])) + '</span></p>';
        }).join('');
    }
}

function proposalSyncOptionSelects() {
    document.querySelectorAll('.proposal-row select[name$="[option_group]"]').forEach(function (select) {
        const current = select.value;
        select.innerHTML = proposalOptionNames.map(function (name) {
            return '<option value="' + name + '">' + name + '</option>';
        }).join('');
        if (proposalOptionNames.includes(current)) select.value = current;
    });
}

function proposalAddOption() {
    let n = proposalOptionNames.length + 1;
    while (proposalOptionNames.includes('Opsi ' + n)) n++;
    const name = 'Opsi ' + n;
    proposalOptionNames.push(name);
    proposalSyncOptionSelects();
    const row = proposalAddRow({ option_group: name });
    if (row) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function proposalAddRow(prefill, container, codePrefix) {
    prefill = prefill || {};
    const wrap = container || document.getElementById('proposal-items');
    let html = document.getElementById('proposal-row-template').innerHTML;
    const index = proposalRowIdx++;
    html = html.split('__INDEX__').join(index);
    const div = document.createElement('div');
    div.innerHTML = '<div class="proposal-row-wrap">' + html + '</div>';
    const row = div.querySelector('.proposal-row');
    wrap.appendChild(row);

    Object.keys(prefill).forEach(function (key) {
        const input = row.querySelector('[name="items[' + index + '][' + key + ']"]');
        if (input) {
            input.value = prefill[key];
        }
    });
    const codeInput = row.querySelector('[data-item-code]');
    if (codeInput) {
        const prefix = codePrefix || proposalCurrentPrefix();
        codeInput.dataset.codePrefix = prefix;
        if (!codeInput.value) codeInput.value = prefix;
    }
    if (!prefill.option_group && row.querySelector('select[name$="[option_group]"]')) {
        row.querySelector('select[name$="[option_group]"]').value = proposalOptionNames[0] || 'Opsi 1';
    }
    if (prefill.price_history && prefill.price_history.length) {
        const picker = row.querySelector('.proposal-price-pick');
        if (picker) {
            picker.innerHTML = '<option value="">{{ __('Price history: pick an older price (optional)') }}</option>' + prefill.price_history.map(function (h) {
                return '<option value="' + (h.id || '') + '" data-price="' + (h.price || 0) + '" data-stock="' + (h.stock_status || '') + '" data-eta="' + (h.stock_eta || '') + '" data-warranty="' + (h.warranty_info || '') + '">' + (h.date || '') + ' - Rp ' + proposalFmt.format(Math.round(h.price || 0)) + '</option>';
            }).join('');
        }
    }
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
        row.remove();
        proposalRecalc();
    });
}

function proposalAddInstallationRow(prefill) {
    prefill = Object.assign({ item_category: 'installation', lead_time: '-', section: 'SERVICES' }, prefill || {});
    const container = document.getElementById('proposal-installation-items');
    const row = proposalAddRow(prefill, container, proposalInstallationPrefix);
    const label = row?.querySelector('[data-item-code-label]');
    if (label) label.textContent = @json(__('Service Code'));
    if (row) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return row;
}

document.querySelectorAll('.proposal-row').forEach(proposalBindRow);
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
});
document.getElementById('proposal-include-installation')?.addEventListener('change', function () {
    const container = document.getElementById('proposal-installation-items');
    if (!container) return;
    container.classList.toggle('hidden', !this.checked);
    if (this.checked && container.querySelectorAll('.proposal-row').length === 0) {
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

// Picker katalog: ketik → pilih → tambah baris terisi.
(function () {
    const input = document.getElementById('proposal-catalog-search');
    const box = document.getElementById('proposal-catalog-results');
    if (!input || !box) return;
    let timer = null;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { box.classList.add('hidden'); box.innerHTML = ''; return; }
        timer = setTimeout(function () {
            fetch('{{ route('products.picker') }}?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (items) {
                    if (!items.length) {
                        box.innerHTML = '<p class="p-3 text-sm text-slate-400">{{ __('Not in catalog, type manually.') }}</p>';
                    } else {
                        box.innerHTML = items.map(function (p) {
                            return '<button type="button" data-p="' + encodeURIComponent(JSON.stringify(p)) + '" class="proposal-pick block w-full border-b border-slate-100 p-3 text-left hover:bg-slate-50 last:border-0 dark:border-slate-700 dark:hover:bg-slate-700/50">' +
                                '<span class="block text-sm font-medium text-slate-800 dark:text-slate-100">' + p.name + '</span>' +
                                '<span class="block text-xs text-slate-500">' + (p.sku || '-') + ' • Rp ' + proposalFmt.format(Math.round(p.default_price)) + ' /' + p.unit + '</span></button>';
                        }).join('');
                    }
                    box.classList.remove('hidden');
                });
        }, 250);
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
        if (p.price_history) {
            const picker = row.querySelector('.proposal-price-pick');
            if (picker) {
                picker.innerHTML = '<option value="">{{ __('Price history: pick an older price (optional)') }}</option>' + p.price_history.map(function (h) {
                    return '<option value="' + (h.id || '') + '" data-price="' + (h.price || 0) + '">' + (h.date || '') + ' - Rp ' + proposalFmt.format(Math.round(h.price || 0)) + (h.supplier ? ' (' + h.supplier + ')' : '') + '</option>';
                }).join('');
            }
        }
        input.value = '';
        box.classList.add('hidden');
        box.innerHTML = '';
        input.focus();
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#proposal-catalog-search') && !e.target.closest('#proposal-catalog-results')) box.classList.add('hidden');
    });
})();

// Pencarian customer untuk mode retail.
(function () {
    const input = document.getElementById('proposal-customer-search');
    const box = document.getElementById('proposal-customer-results');
    const name = document.getElementById('proposal-customer-name');
    const id = document.getElementById('proposal-customer-id');
    if (!input || !box) return;
    const customers = @json(($customers ?? collect())->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'address' => $c->billingAddress()]));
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
        if (id) id.value = btn.dataset.customer;
        if (name) name.value = decodeURIComponent(btn.dataset.name);
        const address = document.querySelector('textarea[name="customer_address"]');
        if (address) address.value = decodeURIComponent(btn.dataset.address || '');
        box.classList.add('hidden');
        box.innerHTML = '';
        input.value = '';
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#proposal-customer-search') && !e.target.closest('#proposal-customer-results')) box.classList.add('hidden');
    });
})();

proposalRecalc();
</script>
