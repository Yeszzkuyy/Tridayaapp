@php
    $groups = $groups ?? collect([$row['option_group'] ?? 'Opsi 1']);
    $selectedOption = $row['option_group'] ?? 'Opsi 1';
    $selectedCategory = $row['item_category'] ?? 'product';
    $taxMode = $row['buying_price_tax_mode'] ?? 'exclude';
    $discountType = $row['discount_type'] ?? 'amount';
    $isNtiCompany = strtoupper(trim((string) ($letterheadValue ?? 'WANI'))) === 'NTI';
    $unitOptions = \App\Models\ProposalItem::UNIT_OPTIONS;
    $unitSelected = strtoupper(trim((string) ($row['unit'] ?? 'PCS')));
    if ($unitSelected === '') {
        $unitSelected = 'PCS';
    }
    if (! in_array($unitSelected, $unitOptions, true)) {
        $unitOptions[] = $unitSelected;
    }
    $unitSelectOptions = collect($unitOptions)->map(fn ($unit) => ['value' => $unit, 'label' => $unit])->all();
    $imageUrl = null;
    if (!empty($row['product_image_path']) && !empty($row['item_id'])) {
        try {
            $imageUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('quotations.item-image', now()->addDays(7), [
                'proposal' => $proposal->id ?? 0,
                'item' => $row['item_id'],
            ]);
        } catch (\Throwable) {
            $imageUrl = null;
        }
    }
@endphp
<div class="proposal-row rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-700/30" data-index="{{ $i }}">
    <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $row['product_id'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][product_price_log_id]" value="{{ $row['product_price_log_id'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][stock_status]" value="{{ $row['stock_status'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][stock_eta]" value="{{ $row['stock_eta'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][warranty_info]" value="{{ $row['warranty_info'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][scope_of_supply]" value="{{ $row['scope_of_supply'] ?? '' }}">
    <input type="hidden" name="items[{{ $i }}][section]" value="{{ $row['section'] ?? 'MATERIAL' }}">
    <input type="hidden" name="items[{{ $i }}][option_label]" value="{{ $row['option_label'] ?? '' }}">

    <div class="flex flex-wrap items-end gap-2 md:flex-nowrap">
        <div class="w-14 shrink-0">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('No.') }}</label>
            <div class="proposal-row-number flex h-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-200">{{ $displayNumber ?? (is_numeric($i) ? ((int) $i + 1) : '') }}</div>
        </div>
        <div class="min-w-[140px] flex-1">
            <label data-item-code-label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ $productLabel ?? __('Product Code') }}</label>
            <input type="text" name="items[{{ $i }}][item_code]" value="{{ $row['item_code'] ?? '' }}"
                    data-item-code data-code-prefix="{{ $itemCodePrefix ?? '' }}"
                    placeholder="{{ ($itemCodePrefix ?? '').'BRC-CX30' }}"
                    class="w-full rounded-xl border-slate-300 text-sm font-mono uppercase focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <div class="w-28 shrink-0">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Option') }}</label>
            <select name="items[{{ $i }}][option_group]" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                @foreach($groups as $groupName)
                    <option value="{{ $groupName }}" @selected($selectedOption === $groupName)>{{ \App\Support\QuotationOptionLabel::localizedKey($groupName) }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-32 shrink-0">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Category') }}</label>
            <select name="items[{{ $i }}][item_category]" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <option value="product" @selected($selectedCategory === 'product')>{{ __('Product') }}</option>
                <option value="installation" @selected($selectedCategory === 'installation')>{{ __('Installation / Services') }}</option>
            </select>
        </div>
        <div class="w-36 shrink-0 {{ $isNtiCompany ? '' : 'hidden' }}" data-service-duration-field>
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Service Duration (Months)') }}</label>
            <input type="number" name="items[{{ $i }}][service_duration_months]" min="0" step="1"
                    value="{{ $row['service_duration_months'] ?? '' }}"
                    placeholder="{{ __('Months') }}" @disabled(! $isNtiCompany)
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <div class="w-40 shrink-0">
            @include('sales.proposals._lead_time_field', [
                'name' => "items[{$i}][lead_time]",
                'value' => $row['lead_time'] ?? '',
                'wrapperClass' => 'w-full',
                'fieldClass' => 'w-full',
            ])
        </div>
        <div class="ml-auto flex shrink-0 items-end justify-end">
            <button type="button" title="{{ __('Delete') }}" data-remove-row
                    data-confirm="Apakah Anda yakin menghapus item ini?"
                    data-confirm-cancel="Batal"
                    data-confirm-label="Ya"
                    data-confirm-tone="danger"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-rose-200 bg-white text-rose-600 transition-all hover:bg-rose-600 hover:text-white active:scale-95 dark:border-slate-700 dark:bg-slate-800">
                <x-icon name="trash" class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" />
            </button>
        </div>
    </div>

    <div class="mt-2">
        <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Product Image') }}</label>
        <div class="md:max-w-xs">
            <input type="file" name="items[{{ $i }}][product_image]" accept="image/jpeg,image/png,image/webp"
                   class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-200 file:px-2 file:py-1 file:text-xs file:font-semibold dark:file:bg-slate-700">
            @if($imageUrl)
                <a href="{{ $imageUrl }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs text-accent-600 hover:underline dark:text-accent-400">
                    <img src="{{ $imageUrl }}" alt="" class="h-6 w-6 rounded object-cover">
                    {{ __('Current image') }}
                </a>
            @endif
        </div>
    </div>

    <div class="mt-2">
        <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Description') }}</label>
        <textarea name="items[{{ $i }}][description]" @if($itemsRequired) required @endif rows="3"
                  data-proposal-description placeholder="{{ __('Item description') }}"
                  class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800"
                  style="resize: vertical;">{{ $row['description'] ?? '' }}</textarea>
    </div>

    <div class="mt-3 grid grid-cols-12 gap-2">
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Qty') }}</label>
            <input type="number" name="items[{{ $i }}][quantity]" required min="0.01" step="0.01" value="{{ $row['quantity'] ?? 1 }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Unit') }}</label>
            <x-glide-select name="items[{{ $i }}][unit]" size="field" :empty="false"
                :label="__('Unit')"
                :options="$unitSelectOptions"
                :value="$unitSelected" />
        </div>
        <div class="col-span-4 md:col-span-2">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Buying Price') }}</label>
            <input type="number" name="items[{{ $i }}][buying_price]" min="0" step="0.01" value="{{ $row['buying_price'] ?? $row['unit_cost'] ?? 0 }}"
                    title="{{ __('Buying price from supplier') }}"
                    class="w-full rounded-xl border-amber-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-amber-700 dark:bg-slate-800">
            @if((float) ($row['buying_price'] ?? 0) <= 0 && filled($row['description'] ?? null))
                @can('create', \App\Models\EstimatorRequest::class)
                    <a href="{{ route('estimator.requests.create', array_filter([
                            'customer_id' => $proposal?->lead?->customer_id,
                            'lead_id' => $proposal?->lead_id ?? $lead?->id,
                            'proposal_id' => $proposal?->id,
                            'product_id' => $row['product_id'] ?? null,
                            'description' => $row['description'] ?? null,
                            'quantity' => $row['quantity'] ?? 1,
                        ])) }}" target="_blank" rel="noopener"
                       class="mt-0.5 inline-block text-xs font-semibold text-amber-600 hover:underline dark:text-amber-400">
                        {{ __('Request price to Estimator') }}
                    </a>
                @endcan
            @endif
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Tax') }}</label>
            <select name="items[{{ $i }}][buying_price_tax_mode]" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <option value="exclude" @selected($taxMode === 'exclude')>{{ __('Excl.') }}</option>
                <option value="include" @selected($taxMode === 'include')>{{ __('Incl.') }}</option>
            </select>
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Margin %') }}</label>
            <input type="number" name="items[{{ $i }}][margin_percent]" min="0" max="999" step="0.01" value="{{ $row['margin_percent'] ?? $defaultMargin ?? 0 }}"
                    title="{{ __('Target Margin (%)') }}" aria-label="{{ __('Target Margin (%)') }}"
                    class="w-full rounded-xl border-emerald-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-emerald-700 dark:bg-slate-800">
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Round') }}</label>
            <select name="items[{{ $i }}][roundup_step]" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                @foreach([-5 => '100.000', -4 => '10.000', -3 => '1.000', 0 => __('None')] as $value => $label)
                    <option value="{{ $value }}" @selected((int) ($row['roundup_step'] ?? -5) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-4 md:col-span-2">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Price / Pricelist') }}</label>
            <input type="number" name="items[{{ $i }}][unit_price]" @if($itemsRequired) required @endif min="0" step="0.01" value="{{ $row['unit_price'] ?? 0 }}"
                    data-auto="{{ !empty($row['unit_price']) ? '0' : '1' }}"
                    class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Disc Type') }}</label>
            <select name="items[{{ $i }}][discount_type]" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                <option value="amount" @selected($discountType !== 'percent')>Rp</option>
                <option value="percent" @selected($discountType === 'percent')>%</option>
            </select>
        </div>
        <div class="col-span-4 md:col-span-1">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Disc') }}</label>
            <input type="number" name="items[{{ $i }}][discount_value]" min="0" step="0.01" value="{{ $row['discount_value'] ?? $row['discount'] ?? 0 }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
        </div>
        <div class="col-span-8 md:col-span-2">
            <label class="mb-0.5 block text-xs font-medium text-[var(--text-secondary)]">{{ __('Total Price') }}</label>
            <div class="flex h-10 items-center justify-between rounded-xl border border-slate-200 bg-white px-3 dark:border-slate-700 dark:bg-slate-900/40">
                <span class="proposal-row-total text-sm font-bold tabular-nums text-slate-800 dark:text-slate-100">Rp 0</span>
                <button type="button" data-apply-margin title="{{ __('Apply margin & rounding') }}"
                        class="text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400">{{ __('Apply') }}</button>
            </div>
        </div>
    </div>

    <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
        <span class="proposal-row-margin text-xs font-semibold text-emerald-600 dark:text-emerald-400">{{ __('Margin') }}: -</span>
        @if($priceHistory->isNotEmpty())
            <select class="proposal-price-pick rounded-xl border-slate-200 bg-white text-xs text-slate-600 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <option value="">{{ __('Price history: pick an older price (optional)') }}</option>
                @foreach($priceHistory as $log)
                    <option value="{{ $log->id }}"
                            data-price="{{ (float) $log->price }}"
                            data-stock="{{ $log->stock_status }}"
                            data-eta="{{ $log->stock_eta }}"
                            data-warranty="{{ $log->warranty_info }}">
                        {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                        - Rp {{ number_format((float) $log->price, 0, ',', '.') }}
                        @if($log->supplier) ({{ $log->supplier->name }}) @endif
                        @if($log->price_includes_tax) ({{ __('incl. VAT') }}) @endif
                    </option>
                @endforeach
            </select>
        @else
            <span></span>
        @endif
    </div>

</div>
