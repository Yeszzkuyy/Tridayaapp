<x-app-layout>
    @php
        $vatLabel = rtrim(rtrim(number_format((float) $taxRate, 2, ',', '.'), '0'), ',');
        $insideCompany = old('letterhead_pt', $prefill['letterhead_pt'] ?? 'WANI');
        $productLabel = \App\Support\QuotationHeader::productColumnLabel($insideCompany);
        $itemCodePrefix = \App\Support\QuotationHeader::itemCodePrefix($insideCompany);
        $priceHistoryByProduct = \App\Models\ProductPriceLog::with('supplier')
            ->where('price_type', 'cost')
            ->whereIn('product_id', $items->pluck('product_id')->filter()->unique())
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('product_id');
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Create Quotation') }}</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $task->title }} · {{ $task->lead?->customer?->name ?? '-' }}</p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <form action="{{ route('inside-sales.quotations.pull-prices', $task) }}" method="POST" data-loading-text="{{ __('Pulling…') }}">
                @csrf
                <x-icon-button type="submit" icon="reset" label="{{ __('Pull Latest Price') }}" title="{{ __('Pull Latest Price') }}" />
            </form>
            <x-back-button :href="route('lead-tasks.show', $task)" />
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
            {{ __('Please check the quotation data below.') }}
        </div>
    @endif

    <form action="{{ route('inside-sales.quotations.store', $task) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Quotation Data') }}</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('No. Quotation') }}</label>
                    <input type="text" readonly value="{{ $prefill['proposal_number'] }}"
                           class="w-full rounded-xl border-slate-300 bg-slate-50 text-sm text-slate-500 dark:border-slate-600 dark:bg-slate-900/60">
                    <p class="mt-1 text-xs text-slate-400">{{ __('Auto-generated from company and sales initials.') }}</p>
                </div>
                <div>
                    <label for="proposal_date" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Date') }} <span class="text-rose-500">*</span></label>
                    <input id="proposal_date" type="date" name="proposal_date" required value="{{ old('proposal_date', $prefill['proposal_date']) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                    @error('proposal_date') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Quotation Type') }}</label>
                    <x-glide-select name="is_retail" size="field"
                        :options="[['value' => '0', 'label' => __('Project')], ['value' => '1', 'label' => __('Retail / Direct Order')]]"
                        :value="old('is_retail', !empty($prefill['is_retail']) ? '1' : '0')" />
                </div>
                <div>
                    <label for="customer" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Organization') }} <span class="text-rose-500">*</span></label>
                    <input id="customer" type="text" name="customer" required maxlength="255" value="{{ old('customer', $prefill['customer']) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div>
                    <label for="contact_name" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Contact') }}</label>
                    <input id="contact_name" type="text" name="contact_name" maxlength="255" value="{{ old('contact_name', $prefill['contact_name']) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div>
                    <label for="contact_email" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('E-mail') }}</label>
                    <input id="contact_email" type="email" name="contact_email" maxlength="255" value="{{ old('contact_email', $prefill['contact_email']) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div>
                    <label for="contact_phone" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Phone') }}</label>
                    <input id="contact_phone" type="text" name="contact_phone" maxlength="50" value="{{ old('contact_phone', $prefill['contact_phone'] ?? \App\Support\QuotationContactPrefill::phone($task->lead?->customer)) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div class="md:col-span-2">
                    <label for="customer_address" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Address') }}</label>
                    <textarea id="customer_address" name="customer_address" rows="2" maxlength="2000"
                              class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">{{ old('customer_address', $prefill['customer_address']) }}</textarea>
                </div>
                <div class="md:col-span-3">
                    <label for="project_description" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Project Description') }}</label>
                    <textarea id="project_description" name="project_description" rows="2" maxlength="3000"
                              class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">{{ old('project_description', $prefill['project_description'] ?? \App\Support\QuotationProjectDescriptionPrefill::forLead($task->lead ?? null, $task ?? null)) }}</textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Payment') }}</label>
                    <div class="flex h-10 items-center rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">{{ \App\Support\QuotationHeader::PAYMENT }}</div>
                    <p class="mt-1 text-xs text-slate-400">{{ __('Locked on the PDF and Google Sheets.') }}</p>
                </div>
                <div>
                    <label class="mb-2 flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <input type="hidden" name="include_installation" value="0">
                        <input type="checkbox" name="include_installation" value="1" @checked(old('include_installation')) class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                        {{ __('Include installation service') }}
                    </label>
                    <p class="text-xs text-slate-400">{{ __('Installation items can be added on the task before generating the quotation.') }}</p>
                </div>
                <div>
                    <label for="warranty_terms" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Warranty Terms') }}</label>
                    <input id="warranty_terms" type="text" name="warranty_terms" maxlength="255" value="{{ old('warranty_terms', $prefill['warranty_terms']) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div>
                    <label for="letterhead_pt" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Company / Kop') }} <span class="text-rose-500">*</span></label>
                    <x-glide-select name="letterhead_pt" size="field"
                        :options="collect($companies)->map(fn ($pt) => ['value' => $pt, 'label' => $pt.' - '.config('companies.'.$pt.'.name')])->all()"
                        :value="old('letterhead_pt', $prefill['letterhead_pt'])" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Shipping Cost (Rp)') }}</label>
                    <input type="number" id="is-shipping" name="shipping_cost" min="0" step="0.01" value="{{ old('shipping_cost', 0) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-2 md:col-span-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Global Discount') }}</label>
                        <input type="number" id="is-global-discount" name="global_discount_value" min="0" step="0.01" value="{{ old('global_discount_value', 0) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Type') }}</label>
                        <x-glide-select name="global_discount_type" size="field"
                            :options="[['value' => 'amount', 'label' => 'Rp'], ['value' => 'percent', 'label' => '%']]"
                            :value="old('global_discount_type', 'amount')" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('VAT Rate (%)') }}</label>
                    <input type="number" id="is-tax-rate" name="tax_rate" min="0" max="100" step="0.01" value="{{ old('tax_rate', $taxRate) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-200">
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                <div>
                    <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Quotation Items') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('Price, disc, and total are recalculated automatically. You can override the unit price.') }}</p>
                </div>
                <a href="{{ route('lead-tasks.show', $task) }}" class="text-xs font-semibold text-accent-600 hover:underline dark:text-accent-400">{{ __('Edit items on task') }}</a>
            </div>

            <div class="space-y-3 p-5">
                @foreach($items as $item)
                    @php
                        $posted = old('items.'.$item->id, []);
                        $margin = (float) ($posted['margin_percent'] ?? $item->target_margin_percent ?? \App\Models\AppSetting::defaultMarginPercent());
                        $buying = (float) ($posted['buying_price'] ?? $item->unit_cost ?? 0);
                        $taxMode = $posted['buying_price_tax_mode'] ?? 'exclude';
                        $price = (float) ($posted['unit_price'] ?? $item->unit_price ?? 0);
                        $discType = $posted['discount_type'] ?? 'amount';
                        $discValue = (float) ($posted['discount_value'] ?? $item->discount ?? 0);
                    @endphp
                    <div class="is-row rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700 dark:bg-slate-700/30" data-item="{{ $item->id }}">
                        <div class="grid grid-cols-12 gap-2">
                            <div class="col-span-12 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ $productLabel }}</label>
                                <input type="text" name="items[{{ $item->id }}][item_code]"
                                       value="{{ $posted['item_code'] ?? $item->item_code ?? '' }}"
                                       data-item-code data-code-prefix="{{ $itemCodePrefix }}"
                                       placeholder="{{ $itemCodePrefix.'BRC-CX30' }}"
                                       class="w-full rounded-xl border-slate-300 text-sm font-mono uppercase dark:border-slate-600 dark:bg-slate-800">
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ $item->description }}</p>
                                <p class="text-xs text-slate-400">{{ $item->scope_of_supply ?: ($item->product?->sku ?: '-') }} · {{ $item->lead_time ?: '-' }}</p>
                                @if($item->stock_status || $item->warranty_info)
                                    <p class="mt-1 text-xs text-slate-400">
                                        @if($item->stock_status){{ $item->stock_status === 'indent' ? __('Indent') : __('Ready') }}{{ $item->stock_eta ? ' '.$item->stock_eta : '' }}@endif
                                        @if($item->warranty_info) · {{ $item->warranty_info }} @endif
                                    </p>
                                @endif
                            </div>
                            <div class="col-span-6 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Option') }}</label>
                                <input type="text" name="items[{{ $item->id }}][option_group]" value="{{ $posted['option_group'] ?? 'Opsi 1' }}"
                                       class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                            </div>
                            <div class="col-span-6 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Category') }}</label>
                                <select name="items[{{ $item->id }}][item_category]" class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                                    <option value="product" @selected(($posted['item_category'] ?? 'product') === 'product')>{{ __('Product') }}</option>
                                    <option value="installation" @selected(($posted['item_category'] ?? 'product') === 'installation')>{{ __('Installation / Services') }}</option>
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Product Image') }}</label>
                                <input type="file" name="items[{{ $item->id }}][product_image]" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-200 file:px-2 file:py-1 file:text-xs file:font-semibold dark:file:bg-slate-700">
                            </div>
                        </div>

                        <div class="mt-2 grid grid-cols-12 gap-2">
                            <div class="col-span-3 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Qty') }}</label>
                                <input type="number" readonly value="{{ $item->quantity }}" class="w-full rounded-xl border-slate-200 bg-slate-100 text-sm dark:border-slate-600 dark:bg-slate-900/50">
                            </div>
                            <div class="col-span-3 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Unit') }}</label>
                                <input type="text" readonly value="{{ $item->unit }}" class="w-full rounded-xl border-slate-200 bg-slate-100 text-sm dark:border-slate-600 dark:bg-slate-900/50">
                            </div>
                            <div class="col-span-6 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Buying Price') }}</label>
                                <input type="number" step="0.01" min="0" name="items[{{ $item->id }}][buying_price]" value="{{ $buying }}" data-buying
                                       class="w-full rounded-xl border-amber-300 text-sm dark:border-amber-700 dark:bg-slate-800">
                            </div>
                            <div class="col-span-3 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Tax') }}</label>
                                <select name="items[{{ $item->id }}][buying_price_tax_mode]" data-tax-mode
                                        class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                                    <option value="exclude" @selected($taxMode === 'exclude')>{{ __('Excl.') }}</option>
                                    <option value="include" @selected($taxMode === 'include')>{{ __('Incl.') }}</option>
                                </select>
                            </div>
                            <div class="col-span-3 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Margin %') }}</label>
                                <input type="number" step="0.01" min="0" name="items[{{ $item->id }}][margin_percent]" value="{{ $margin }}" data-margin
                                       class="w-full rounded-xl border-emerald-300 text-sm dark:border-emerald-700 dark:bg-slate-800">
                            </div>
                            <div class="col-span-3 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Round') }}</label>
                                <select name="items[{{ $item->id }}][roundup_step]" data-roundup class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                                    @foreach([-5 => '100.000', -4 => '10.000', -3 => '1.000', 0 => __('None')] as $value => $label)
                                        <option value="{{ $value }}" @selected((int) ($posted['roundup_step'] ?? -5) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-4 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Price / Pricelist') }}</label>
                                <input type="number" step="0.01" min="0" name="items[{{ $item->id }}][unit_price]" value="{{ $price }}" data-price data-auto="{{ $price > 0 ? '0' : '1' }}"
                                       class="w-full rounded-xl border-slate-300 text-sm font-semibold dark:border-slate-600 dark:bg-slate-800">
                            </div>
                            <div class="col-span-2 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Disc Type') }}</label>
                                <select name="items[{{ $item->id }}][discount_type]" data-disc-type class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                                    <option value="amount" @selected($discType !== 'percent')>Rp</option>
                                    <option value="percent" @selected($discType === 'percent')>%</option>
                                </select>
                            </div>
                            <div class="col-span-2 md:col-span-1">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Disc') }}</label>
                                <input type="number" step="0.01" min="0" name="items[{{ $item->id }}][discount_value]" value="{{ $discValue }}" data-disc-value
                                       class="w-full rounded-xl border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
                            </div>
                            <div class="col-span-8 md:col-span-2">
                                <label class="mb-0.5 block text-xs text-slate-500">{{ __('Total Price') }}</label>
                                <div class="flex h-10 items-center rounded-xl border border-slate-200 bg-white px-3 text-sm font-bold tabular-nums dark:border-slate-700 dark:bg-slate-900/40" data-row-total>Rp 0</div>
                            </div>
                        </div>

                        @include('sales.proposals._lead_time_field', [
                            'name' => "items[{$item->id}][lead_time]",
                            'value' => $posted['lead_time'] ?? $item->lead_time ?? '',
                            'wrapperClass' => 'mt-2',
                            'fieldClass' => 'w-full',
                        ])
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-3 border-t border-slate-100 px-5 py-4 dark:border-slate-700/60 sm:grid-cols-2">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    <p>{{ __('VAT :rate% is calculated from net sales before shipping.', ['rate' => $vatLabel]) }}</p>
                    <p class="mt-2">{{ __('Global discount is applied before VAT and shipping.') }}</p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-slate-500 dark:text-slate-400">{{ __('Subtotal') }}: <span data-sum-subtotal class="font-semibold text-slate-800 dark:text-slate-100">Rp 0</span></p>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">{{ __('Discount') }}: <span data-sum-discount class="font-semibold text-slate-800 dark:text-slate-100">Rp 0</span></p>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">{{ __('VAT') }}: <span data-sum-tax class="font-semibold text-slate-800 dark:text-slate-100">Rp 0</span></p>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">{{ __('Shipping') }}: <span data-sum-shipping class="font-semibold text-slate-800 dark:text-slate-100">Rp 0</span></p>
                    <p class="mt-2 text-lg font-extrabold text-slate-900 dark:text-white" data-sum-grand>Rp 0</p>
                </div>
            </div>
        </div>

        @if(! empty($quantityWarnings))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-800/60 dark:bg-amber-500/10">
                <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">{{ __('Check item quantities') }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-relaxed text-amber-700 dark:text-amber-300">
                    @foreach($quantityWarnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex items-center justify-end gap-3">
            <x-secondary-button as="a" :href="route('lead-tasks.show', $task)">{{ __('Cancel') }}</x-secondary-button>
            <x-primary-button type="submit">{{ __('Generate Quotation') }}</x-primary-button>
        </div>
    </form>

    <script>
        const isFmt = new Intl.NumberFormat('id-ID');
        const isVat = () => parseFloat(document.getElementById('is-tax-rate')?.value || 0) || 0;
        function isRoundUp(value, step) {
            const s = parseInt(step, 10);
            if (!s) return Math.round(value * 100) / 100;
            const factor = Math.pow(10, Math.abs(s));
            return Math.ceil(value / factor) * factor;
        }
        function isRecalc() {
            let subtotal = 0;
            document.querySelectorAll('.is-row').forEach(function (row) {
                const qty = parseFloat(row.querySelector('input[readonly][value]')?.value || 0) || 0;
                const price = parseFloat(row.querySelector('[data-price]')?.value || 0) || 0;
                const type = row.querySelector('[data-disc-type]')?.value || 'amount';
                const value = parseFloat(row.querySelector('[data-disc-value]')?.value || 0) || 0;
                const gross = qty * price;
                const disc = Math.min(gross, type === 'percent' ? gross * Math.min(100, value) / 100 : value);
                const total = Math.max(0, gross - disc);
                subtotal += total;
                const label = row.querySelector('[data-row-total]');
                if (label) label.textContent = 'Rp ' + isFmt.format(Math.round(total));
            });
            const gType = document.querySelector('[name="global_discount_type"]')?.value || 'amount';
            const gValue = parseFloat(document.getElementById('is-global-discount')?.value || 0) || 0;
            const discount = Math.min(subtotal, gType === 'percent' ? subtotal * Math.min(100, gValue) / 100 : gValue);
            const tax = Math.max(0, (subtotal - discount) * isVat() / 100);
            const shipping = parseFloat(document.getElementById('is-shipping')?.value || 0) || 0;
            document.querySelector('[data-sum-subtotal]').textContent = 'Rp ' + isFmt.format(Math.round(subtotal));
            document.querySelector('[data-sum-discount]').textContent = 'Rp ' + isFmt.format(Math.round(discount));
            document.querySelector('[data-sum-tax]').textContent = 'Rp ' + isFmt.format(Math.round(tax));
            document.querySelector('[data-sum-shipping]').textContent = 'Rp ' + isFmt.format(Math.round(shipping));
            document.querySelector('[data-sum-grand]').textContent = 'Rp ' + isFmt.format(Math.round(Math.max(0, subtotal - discount + tax + shipping)));
        }
        document.querySelectorAll('.is-row').forEach(function (row) {
            const qty = parseFloat(row.querySelector('input[readonly][value]')?.value || 0) || 0;
            const buying = row.querySelector('[data-buying]');
            const taxMode = row.querySelector('[data-tax-mode]');
            const margin = row.querySelector('[data-margin]');
            const roundup = row.querySelector('[data-roundup]');
            const price = row.querySelector('[data-price]');
            function apply() {
                let net = parseFloat(buying?.value || 0) || 0;
                if (taxMode?.value === 'include') net = net / 1.11;
                const value = net * (1 + (parseFloat(margin?.value || 0) || 0) / 100);
                if (price) price.value = isRoundUp(value, roundup?.value || '0');
                isRecalc();
            }
            [buying, taxMode, margin, roundup].forEach(function (el) { el?.addEventListener('change', apply); });
            price?.addEventListener('input', function () { price.dataset.auto = '0'; isRecalc(); });
            row.querySelectorAll('[data-disc-type], [data-disc-value]').forEach(function (el) { el.addEventListener('input', isRecalc); });
        });
        document.getElementById('is-shipping')?.addEventListener('input', isRecalc);
        document.getElementById('is-global-discount')?.addEventListener('input', isRecalc);
        document.getElementById('is-tax-rate')?.addEventListener('input', isRecalc);
        document.querySelector('[name="global_discount_type"]')?.addEventListener('change', isRecalc);
        const insideCodePrefixes = @json(\App\Support\QuotationHeader::ITEM_CODE_PREFIXES);
        function insideApplyCodePrefix() {
            const pt = (document.querySelector('[name="letterhead_pt"]')?.value || 'WANI').toUpperCase();
            const prefix = insideCodePrefixes[pt] || insideCodePrefixes.WANI;
            document.querySelectorAll('[data-item-code]').forEach(function (input) {
                let value = (input.value || '').trim();
                Object.values(insideCodePrefixes).forEach(function (oldPrefix) {
                    if (value.toUpperCase().startsWith(oldPrefix.toUpperCase())) value = value.slice(oldPrefix.length);
                });
                value = value.replace(/^[-\s]+/, '');
                input.dataset.codePrefix = prefix;
                input.value = value === '' ? prefix : prefix + value;
            });
        }
        document.querySelector('[name="letterhead_pt"]')?.addEventListener('change', insideApplyCodePrefix);
        isRecalc();
    </script>
</x-app-layout>
