<x-app-layout>
    <div>
        @php
            $backHref = $isEstimatorPricelist ? route('estimator.dashboard') : route('sales.dashboard');
            $searchFilters = array_filter([
                'search' => $filters['search'],
                'category' => $filters['category'],
            ], fn ($value) => $value !== null && $value !== '');
            $statusFilters = array_merge(
                $searchFilters,
                request()->boolean('price_review') ? ['price_review' => 1] : [],
            );
            $categoryOptions = collect(\App\Models\Product::SALE_CATEGORIES)
                ->map(fn ($category) => [
                    'value' => $category,
                    'label' => \App\Models\Product::saleCategoryLabel($category),
                ])
                ->all();
            $statusOptions = [
                'all' => __('All Products'),
                'active' => __('Active'),
                'needs_recheck' => __('Needs Recheck'),
                'expiring_soon' => __('Expiring Soon'),
            ];
            if ($canViewMargin) {
                $statusOptions['negative_margin'] = __('Negative Margin');
            }
            $showPricingTable = $isEstimatorPricelist || $canViewMargin;
            $hasListFilters = filled($filters['search']) || filled($filters['category'])
                || $selectedStatus !== 'all' || request()->boolean('price_review');
        @endphp
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-slate-100">{{ $isEstimatorPricelist ? __('Pricelist') : __('Product Catalog') }}</h1>
                @unless($isEstimatorPricelist)
                    <p class="mt-1 text-slate-500">{{ __('Master goods & services for proposal BOQ.') }}</p>
                @endunless
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-back-button :href="$backHref" />
                @can('manageCost', \App\Models\Product::class)
                    <x-icon-button as="a" icon="edit" href="{{ route('products.bulk-price') }}"
                                   label="{{ __('Bulk Price Update') }}" title="{{ __('Bulk Price Update') }}" />
                @endcan
                @canany(['manage-sales', 'manage-admin', 'manage-products'])
                    <x-icon-button variant="solid" as="a" icon="add" href="{{ route('products.create') }}"
                                   label="{{ __('Add Product') }}" title="{{ __('Add Product') }}" />
                @endcanany
            </div>
        </div>

        <form method="GET" action="{{ route('products.index') }}"
              class="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800 sm:flex-row sm:items-end">
            @if($selectedStatus !== 'all')
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
            @endif
            @if(request()->boolean('price_review'))
                <input type="hidden" name="price_review" value="1">
            @endif
            <label class="min-w-0 flex-1">
                <span class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">{{ __('Search') }}</span>
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search product name or SKU...') }}"
                       class="h-10 w-full rounded-xl border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/60 dark:text-slate-100 dark:placeholder:text-slate-500">
            </label>
            <div class="w-full sm:w-64">
                <x-glide-select name="category" :options="$categoryOptions" :value="$filters['category']"
                                :label="__('Category')" :empty-label="__('All Categories')" size="field" :menu-width="260" />
            </div>
            <div class="flex shrink-0 items-end gap-2">
                <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
                <x-icon-button as="a" icon="reset" href="{{ route('products.index') }}" title="{{ __('Reset') }}" />
                @can('manageCost', \App\Models\Product::class)
                    <x-icon-button as="a" icon="view"
                                   href="{{ route('products.index', array_merge($searchFilters, ['price_review' => 1])) }}"
                                   label="{{ __('Review Prices') }}" title="{{ __('Review Prices') }}" />
                @endcan
            </div>
        </form>

        @if($showPricingTable)
            <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ __('Price Status filters') }}">
                @foreach($statusOptions as $key => $label)
                    @php
                        $count = $statusCounts[$key] ?? 0;
                        $isSelected = $selectedStatus === $key;
                        $chipLabel = $label.' ('.number_format($count).')';
                        $href = $key === 'all'
                            ? route('products.index', $statusFilters)
                            : route('products.index', array_merge($statusFilters, ['status' => $key]));
                        $statusIcon = match ($key) {
                            'active' => 'check-circle',
                            'needs_recheck' => 'clock',
                            'expiring_soon' => 'calendar',
                            'negative_margin' => 'chart-bar',
                            default => 'filter',
                        };
                        $statusStyle = match ($key) {
                            'active' => '!text-emerald-700 !border-emerald-200 hover:!border-emerald-600 hover:!bg-emerald-600 hover:!text-white dark:!text-emerald-300 dark:!border-emerald-800',
                            'needs_recheck', 'expiring_soon' => '!text-amber-700 !border-amber-200 hover:!border-amber-600 hover:!bg-amber-600 hover:!text-white dark:!text-amber-300 dark:!border-amber-800',
                            'negative_margin' => '!text-red-700 !border-red-200 hover:!border-red-600 hover:!bg-red-600 hover:!text-white dark:!text-red-300 dark:!border-red-800',
                            default => '',
                        };
                        $selectedStyle = match ($key) {
                            'active' => '!border-emerald-600 !bg-emerald-600 !text-white',
                            'needs_recheck', 'expiring_soon' => '!border-amber-600 !bg-amber-600 !text-white',
                            'negative_margin' => '!border-red-600 !bg-red-600 !text-white',
                            default => '!border-accent-600 !bg-accent-600 !text-white',
                        };
                    @endphp
                    <x-icon-button as="a" :href="$href" :icon="$statusIcon"
                                   :label="$chipLabel"
                                   :title="$chipLabel"
                                   aria-current="{{ $isSelected ? 'page' : 'false' }}"
                                   class="{{ $isSelected ? $selectedStyle : $statusStyle }}" />
                @endforeach
            </nav>
        @endif

        @can('manageCost', \App\Models\Product::class)
            @if($needsPriceReviewCount > 0)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                    <span class="flex items-center gap-2"><x-icon name="clock" class="h-4 w-4 shrink-0" />{{ __(':count products have a selling price equal to the cost price and need review.', ['count' => $needsPriceReviewCount]) }}</span>
                    <x-icon-button as="a" icon="view" href="{{ route('products.index', ['price_review' => 1]) }}" label="{{ __('Open Review List') }}" title="{{ __('Open Review List') }}" />
                </div>
            @endif
        @endcan

        @if($showPricingTable)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
                     aria-label="{{ __('Product Pricing') }}">
                <div class="overflow-x-auto">
                    <table class="min-w-[900px] w-full text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-900/50 dark:text-slate-400">
                            <tr>
                                <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Product') }}</th>
                                <th scope="col" class="px-4 py-3 text-right sm:px-5">{{ __('Cost') }}</th>
                                @unless($isEstimatorPricelist)
                                    <th scope="col" class="px-4 py-3 text-right sm:px-5">{{ __('Selling Price') }}</th>
                                @endunless
                                @if($canViewMargin)
                                    <th scope="col" class="px-4 py-3 text-right sm:px-5">{{ __('Margin Value') }}</th>
                                @endif
                                <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Supplier') }}</th>
                                <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Price Status') }}</th>
                                <th scope="col" class="px-4 py-3 sm:px-5">{{ __('Last Updated') }}</th>
                                <th scope="col" class="px-4 py-3 text-right sm:px-5">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            @forelse($products as $product)
                                @php
                                    $log = $product->latestCostLog;
                                    $validUntil = $log?->valid_until;
                                    $isExpired = $validUntil ? $validUntil->copy()->endOfDay()->isPast() : false;
                                    $isExpiringSoon = $validUntil && ! $isExpired && $validUntil->lte($expiringThrough);
                                    $marginAmount = $product->pricelist_margin_amount;
                                    $marginPercent = $product->pricelist_margin_percent;
                                @endphp
                                <tr class="align-top transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                                    <td class="min-w-[260px] px-4 py-4 sm:px-5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $product->name }}</p>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $product->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                                {{ $product->is_active ? __('Active Product') : __('Inactive Product') }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            {{ $product->sku ?: '-' }} <span aria-hidden="true">·</span>
                                            {{ \App\Models\Product::saleCategoryLabel($product->category) }} <span aria-hidden="true">·</span>
                                            {{ $product->unit ?: '-' }}
                                        </p>
                                        @unless($log)
                                            <p class="mt-1 text-xs italic text-slate-500 dark:text-slate-400">
                                                {{ __('No price history yet. Use Set Price to create its first price record.') }}
                                            </p>
                                        @endunless
                                        @if($log && ($log->stock_status || $log->warranty_info))
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                @if($log->stock_status)
                                                    {{ __('Stock') }}: {{ $log->stock_status === 'indent' ? __('Indent').($log->stock_eta ? ' ('.$log->stock_eta.')' : '') : __('Ready') }}
                                                @endif
                                                @if($log->stock_status && $log->warranty_info)<span aria-hidden="true">·</span>@endif
                                                @if($log->warranty_info){{ __('Warranty') }}: {{ $log->warranty_info }}@endif
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-right tabular-nums sm:px-5">
                                        @if($log)
                                            <span class="font-semibold text-slate-900 dark:text-slate-100">Rp {{ number_format((float) $log->price, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    @unless($isEstimatorPricelist)
                                        <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-200 sm:px-5">
                                            Rp {{ number_format((float) $product->default_price, 0, ',', '.') }}
                                        </td>
                                    @endunless
                                    @if($canViewMargin)
                                        <td class="whitespace-nowrap px-4 py-4 text-right tabular-nums sm:px-5">
                                            @if($marginAmount !== null && $marginPercent !== null)
                                                @php
                                                    $marginTone = $marginAmount < 0
                                                        ? 'text-red-700 dark:text-red-300'
                                                        : ($marginAmount > 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-600 dark:text-slate-300');
                                                @endphp
                                                <span class="font-semibold {{ $marginTone }}">
                                                    {{ $marginAmount < 0 ? '-' : '' }}Rp {{ number_format(abs($marginAmount), 0, ',', '.') }}
                                                </span>
                                                <span class="mt-0.5 block text-xs {{ $marginTone }}">
                                                    @if($marginPercent < 0)
                                                        {{ __('Loss :percentage%', ['percentage' => number_format($marginPercent, 1, '.', ',')]) }}
                                                    @elseif($marginPercent > 0)
                                                        {{ __('Margin :percentage%', ['percentage' => number_format($marginPercent, 1, '.', ',')]) }}
                                                    @else
                                                        {{ __('Break-even') }}
                                                    @endif
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="max-w-[190px] px-4 py-4 text-sm text-slate-600 dark:text-slate-300 sm:px-5">
                                        {{ $log?->supplier?->name ?? '-' }}
                                    </td>
                                    <td class="min-w-[190px] px-4 py-4 sm:px-5">
                                        @if(! $log || ! $validUntil)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                                <span class="h-2 w-2 rounded-full bg-slate-400" aria-hidden="true"></span>
                                                {{ __('Needs Recheck') }}
                                            </span>
                                        @elseif($isExpired)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200">
                                                <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                                                {{ __('Expired :date - Needs Recheck', ['date' => $validUntil->format('d M Y')]) }}
                                            </span>
                                        @elseif($isExpiringSoon)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                                                <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                            {{ __('Expiring Soon - :date', ['date' => $validUntil->format('d M Y')]) }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                                                <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                                {{ __('Active (Valid until :date)', ['date' => $validUntil->format('d M Y')]) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-500 dark:text-slate-400 sm:px-5">
                                        {{ $log?->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-4 text-right sm:px-5">
                                        @can('manageCost', \App\Models\Product::class)
                                            @php $priceAction = $log ? __('Update Price') : __('Set Price'); @endphp
                                            <x-icon-button as="a" icon="upload" href="{{ route('products.price.edit', $product) }}"
                                                           :label="$priceAction" :title="$priceAction" />
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 6 + (int) (! $isEstimatorPricelist) + (int) $canViewMargin }}" class="px-5 py-14 text-center">
                                        <x-empty-state label="{{ __('products') }}"
                                                       :description="$hasListFilters ? __('No products match your search or filters. Try changing the search or status.') : __('No products yet.')" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500 dark:border-slate-700/60 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <span>{{ __('Showing :first-:last of :total products', ['first' => $products->firstItem() ?? 0, 'last' => $products->lastItem() ?? 0, 'total' => $products->total()]) }}</span>
                    <span>{{ __('Prices are shown in Indonesian Rupiah.') }}</span>
                </div>
            </section>
        @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                @forelse($products as $product)
                    @php
                        $log = $product->latestCostLog;
                        $validUntil = $log?->valid_until;
                        $isExpired = $validUntil ? $validUntil->copy()->endOfDay()->isPast() : false;
                    @endphp
                    <div class="flex flex-col gap-4 p-4 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $product->name }}</p>
                                @unless($product->is_active)
                                    <span class="inline-flex rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-600 dark:text-slate-300">{{ __('Inactive Product') }}</span>
                                @endunless
                                @can('manageCost', \App\Models\Product::class)
                                    @if($product->cost_price !== null && (float) $product->default_price === (float) $product->cost_price)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">{{ __('Review Price') }}</span>
                                    @endif
                                @endcan
                                @can('viewCost', \App\Models\Product::class)
                                    @if($validUntil && ! $isExpired)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                                            <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                            {{ __('Active (Valid until :date)', ['date' => $validUntil->format('d M Y')]) }}
                                        </span>
                                    @elseif($validUntil)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200">
                                            <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            {{ __('Expired :date - Needs Recheck', ['date' => $validUntil->format('d M Y')]) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                            <span class="h-2 w-2 rounded-full bg-slate-400" aria-hidden="true"></span>
                                            {{ __('Needs Recheck') }}
                                        </span>
                                    @endif
                                @endcan
                            </div>

                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ $product->sku ?? '-' }} • {{ \App\Models\Product::saleCategoryLabel($product->category) }} • /{{ $product->unit }}
                                @unless($isEstimatorPricelist)
                                    • {{ __('Selling Price') }}: <span class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($product->default_price, 0, ',', '.') }}</span>
                                @endunless
                            </p>

                            @can('viewCost', \App\Models\Product::class)
                                @if($log)
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 rounded-xl border border-slate-100 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-700 dark:border-slate-700/70 dark:bg-slate-900/40 dark:text-slate-200">
                                        <span>
                                            <span class="text-slate-500 dark:text-slate-400">{{ __('Cost') }}:</span>
                                            <strong class="font-bold tabular-nums text-slate-900 dark:text-slate-100">Rp {{ number_format((float) $log->price, 0, ',', '.') }}</strong>
                                        </span>
                                        @if($log->supplier)
                                            <span>
                                                <span class="text-slate-500 dark:text-slate-400">{{ __('Supplier') }}:</span>
                                                <strong class="font-semibold">{{ $log->supplier->name }}</strong>
                                            </span>
                                        @endif
                                        @if($log->stock_status)
                                            <span>
                                                <span class="text-slate-500 dark:text-slate-400">{{ __('Stock') }}:</span>
                                                <strong class="font-semibold">{{ $log->stock_status === 'indent' ? __('Indent').($log->stock_eta ? ' ('.$log->stock_eta.')' : '') : __('Ready') }}</strong>
                                            </span>
                                        @endif
                                        @if($log->warranty_info)
                                            <span>
                                                <span class="text-slate-500 dark:text-slate-400">{{ __('Warranty') }}:</span>
                                                <strong class="font-semibold">{{ $log->warranty_info }}</strong>
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ __('Updated') }} {{ $log->created_at?->format('d M Y') }}
                                        </span>
                                    </div>
                                @else
                                    <p class="text-xs italic text-slate-400 dark:text-slate-500">{{ __('No cost price recorded yet.') }}</p>
                                @endif
                            @endcan
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            @can('manageCost', \App\Models\Product::class)
                                <x-icon-button as="a" icon="upload" href="{{ route('products.price.edit', $product) }}" label="{{ __('Update Price') }}" title="{{ __('Update Price') }}" />
                            @endcan
                            @canany(['manage-sales', 'manage-admin'])
                                <x-icon-button as="a" icon="edit" href="{{ route('products.edit', $product) }}" title="{{ __('Edit') }}" />
                                @if($product->is_active)
                                    <form action="{{ route('products.destroy', $product) }}" method="POST" class="inline"
                                          data-confirm="{{ __('Deactivate this product?') }}" data-confirm-tone="warning">
                                        @csrf @method('DELETE')
                                        <x-icon-button icon="delete" type="submit" title="{{ __('Deactivate') }}" />
                                    </form>
                                @endif
                            @endcanany
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-sm text-slate-500">{{ __('No products yet.') }}</p>
                @endforelse
            </div>
        </div>
        @endif
        @if($products->hasPages())
            <div class="mt-4">{{ $products->links() }}</div>
        @endif
    </div>
</x-app-layout>
