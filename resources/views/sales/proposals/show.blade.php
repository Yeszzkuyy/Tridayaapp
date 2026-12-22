<x-app-layout>
    @php
        $isInsideSalesContext = request()->routeIs('inside-sales.*');
        $proposalIndexRoute = $isInsideSalesContext ? route('inside-sales.quotations.index') : route('sales.proposals.index');
        $proposalShowRoute = fn ($proposal) => $isInsideSalesContext
            ? route('inside-sales.quotations.show', $proposal)
            : route('sales.proposals.show', $proposal);
        $proposalEditRoute = fn ($proposal) => $isInsideSalesContext
            ? route('inside-sales.quotations.edit', $proposal)
            : route('sales.proposals.edit', $proposal);
        $isOwner = in_array(auth()->id(), array_filter([
            $proposal->created_by,
            $proposal->sales_owner_id,
            $proposal->lead?->assigned_to,
        ]), true);
        $options = $proposal->optionTotals();
        $multiOption = $proposal->isMultiOption();
        $sheetMapping = $proposal->quotationMapping();
        $sheetUrl = $sheetMapping && filled($sheetMapping->spreadsheet_id)
            ? 'https://docs.google.com/spreadsheets/d/'.$sheetMapping->spreadsheet_id.'/edit'
            : null;
        $taxPercent = $proposal->tax_rate !== null
            ? rtrim(rtrim(number_format((float) $proposal->tax_rate, 2, ',', '.'), '0'), ',')
            : null;
    @endphp
    <div>
        <section class="mb-6 rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="font-outfit text-2xl font-bold tracking-tight text-content-primary">{{ $proposal->proposal_number }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-proposal-status-badge :status="$proposal->status" />
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold"
                              style="color: var(--info); background-color: color-mix(in srgb, var(--info) 12%, transparent);">
                            {{ $proposal->typeLabel() }}
                        </span>
                        <span class="text-xs text-content-tertiary">{{ __('Last updated') }} {{ $proposal->updated_at?->translatedFormat('d M Y H:i') }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-handoff-status :proposal="$proposal" />
                        @if($proposal->sent_at)
                            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold"
                                  style="color: var(--success); background-color: color-mix(in srgb, var(--success) 12%, transparent);">
                                {{ __('Sent via :channel', ['channel' => $proposal->sentChannelLabel() ?? __('Manual')]) }}
                                · {{ $proposal->sent_at->translatedFormat('d M Y H:i') }}
                            </span>
                        @endif
                    </div>
                    @if($proposal->google_sheet_tab_name)
                        <p class="mt-2 text-xs text-content-tertiary">
                            {{ __('Google Sheets') }}:
                            @if($sheetUrl)
                                <a href="{{ $sheetUrl }}" target="_blank" rel="noopener" class="font-semibold text-accent-600 hover:underline">{{ $proposal->google_sheet_tab_name }}</a>
                            @else
                                <span class="font-semibold text-content-secondary">{{ $proposal->google_sheet_tab_name }}</span>
                            @endif
                        </p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    @if($isOwner || auth()->user()?->can('manage-inside-sales'))
                        <form action="{{ $isInsideSalesContext ? route('inside-sales.quotations.clone', $proposal) : route('sales.proposals.clone', $proposal) }}" method="POST"
                              data-confirm="{{ __('All items, margins, options, and images are copied into a new quotation number.') }}"
                              data-confirm-title="{{ __('Clone this quotation?') }}"
                              data-confirm-tone="info"
                              data-confirm-label="{{ __('Yes, clone') }}">
                            @csrf
                            <x-icon-button icon="add" label="{{ __('Clone') }}" title="{{ __('Duplicate / Clone Quotation') }}" type="submit" />
                        </form>
                    @endif
                    <x-icon-button as="a" icon="back" href="{{ $proposalIndexRoute }}" title="{{ __('Back') }}" />
                </div>
            </div>

            <div class="mt-5 border-t border-line pt-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Grand Total') }}</p>
                        <p class="mt-1 font-outfit text-3xl font-extrabold tabular-nums text-content-primary">Rp {{ number_format($proposal->grand_total, 0, ',', '.') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold" style="color: var(--success); background-color: color-mix(in srgb, var(--success) 12%, transparent);">
                            {{ $proposal->status === 'accepted' ? __('Jadi PO') : __('Belum Jadi PO') }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold" style="color: var(--danger); background-color: color-mix(in srgb, var(--danger) 12%, transparent);">
                            {{ in_array($proposal->status, ['rejected', 'cancelled', 'expired'], true) ? __('Tidak Jadi PO') : __('Belum Tidak Jadi PO') }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Quotation Information') }}</h2>
                <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Customer') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->customer ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Quotation Date') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->proposal_date?->translatedFormat('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Valid Until') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->valid_until?->translatedFormat('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Sales Owner') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->ownerUser()?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Prepared By') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->creator?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-content-tertiary">{{ __('Quotation Number') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-content-primary">{{ $proposal->proposal_number }}</dd>
                    </div>
                    @if($proposal->include_installation || $proposal->hasInstallation())
                        <div>
                            <dt class="text-xs font-medium text-content-tertiary">{{ __('Installation') }}</dt>
                            <dd class="mt-1 text-sm font-medium text-content-primary">{{ __('Included') }}</dd>
                        </div>
                    @endif
                    @if($proposal->priceRequest)
                        <div>
                            <dt class="text-xs font-medium text-content-tertiary">{{ __('Price Request') }}</dt>
                            <dd class="mt-1">
                                <a href="{{ route('sales.price-requests.show', $proposal->priceRequest) }}" class="text-sm font-semibold text-accent-600 hover:underline dark:text-accent-400">#{{ $proposal->priceRequest->id }}</a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="rounded-2xl border border-line bg-surface shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Quotation Items') }}</h2>
                    @can('create', \App\Models\EstimatorRequest::class)
                        <x-icon-button as="a" icon="tools"
                                       :href="route('estimator.requests.create', [
                                           'customer_id' => $proposal->lead?->customer_id,
                                           'lead_id' => $proposal->lead_id,
                                           'proposal_id' => $proposal->id,
                                       ])"
                                       label="{{ __('Request Product Price') }}"
                                       title="{{ __('Request Product Price') }}" />
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    @foreach($options as $option)
                        @if($multiOption)
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-elevated px-5 py-2">
                                <p class="text-sm font-bold text-content-primary">{{ $option['localized_name'] ?? $option['display_name'] ?? $option['name'] }}</p>
                                <p class="text-xs text-content-tertiary">{{ __('Subtotal') }}:
                                    <span class="font-semibold tabular-nums text-content-primary">Rp {{ number_format($option['subtotal'], 0, ',', '.') }}</span>
                                </p>
                            </div>
                        @endif
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-line text-left text-xs font-semibold uppercase tracking-wider text-content-secondary">
                                    <th class="px-3 py-3">#</th>
                                    <th class="px-3 py-3">{{ __('Image') }}</th>
                                    <th class="px-3 py-3">{{ __('Product / Description') }}</th>
                                    <th class="px-3 py-3 text-right">{{ __('Qty') }}</th>
                                    <th class="px-3 py-3">{{ __('Unit') }}</th>
                                    <th class="px-3 py-3 text-right">{{ __('Price / Pricelist') }}</th>
                                    <th class="px-3 py-3 text-right">{{ __('Disc') }}</th>
                                    <th class="px-5 py-3 text-right">{{ __('Total Price') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($option['items'] as $rowIndex => $item)
                                    @php
                                        $itemImage = null;
                                        if ($item->hasProductImage()) {
                                            try {
                                                $itemImage = \Illuminate\Support\Facades\URL::temporarySignedRoute('quotations.item-image', now()->addDays(7), ['proposal' => $proposal->id, 'item' => $item->id]);
                                            } catch (\Throwable) {
                                                $itemImage = null;
                                            }
                                        }
                                    @endphp
                                    <tr class="border-b border-line last:border-0">
                                        <td class="px-3 py-4 text-content-tertiary">{{ $rowIndex + 1 }}</td>
                                        <td class="px-3 py-4">
                                            @if($itemImage)
                                                <a href="{{ $itemImage }}" target="_blank" rel="noopener">
                                                    <img src="{{ $itemImage }}" alt="" class="h-10 w-10 rounded-lg object-cover">
                                                </a>
                                            @endif
                                        </td>
                                        <td class="px-3 py-4">
                                            <p class="text-sm font-medium text-content-primary">{{ $item->description }}</p>
                                            <p class="mt-0.5 text-xs text-content-tertiary">
                                                {{ $item->unit ?: __('Unit') }}
                                                @if($item->isInstallation())
                                                    · <span class="font-semibold">{{ __('Installation / Services') }}</span>
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-3 py-4 text-right tabular-nums text-content-secondary">{{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="px-3 py-4 text-content-secondary">{{ $item->unit }}</td>
                                        <td class="px-3 py-4 text-right tabular-nums text-content-secondary">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="px-3 py-4 text-right tabular-nums text-content-secondary">
                                            @if((float) $item->discount_value > 0)
                                                {{ $item->discount_type === 'percent' ? rtrim(rtrim(number_format((float) $item->discount_value, 2, ',', '.'), '0'), ',').'%' : 'Rp '.number_format((float) $item->discount_value, 0, ',', '.') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-right font-semibold tabular-nums text-content-primary">Rp {{ number_format($item->lineTotal(), 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if($multiOption)
                            <div class="flex justify-end border-b border-line px-5 py-3">
                                <dl class="w-full max-w-sm space-y-1 text-xs">
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="text-content-secondary">{{ __('Disc') }}</dt>
                                        <dd class="tabular-nums text-content-primary">Rp {{ number_format($option['discount'], 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="text-content-secondary">{{ __('Tax') }}</dt>
                                        <dd class="tabular-nums text-content-primary">Rp {{ number_format($option['tax'], 0, ',', '.') }}</dd>
                                    </div>
                                    @if($option['shipping'] > 0)
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-content-secondary">{{ __('Shipping') }}</dt>
                                            <dd class="tabular-nums text-content-primary">Rp {{ number_format($option['shipping'], 0, ',', '.') }}</dd>
                                        </div>
                                    @endif
                                    <div class="flex items-center justify-between gap-4 border-t border-line pt-2">
                                        <dt class="font-semibold text-content-secondary">{{ __('Grand Total') }} {{ $option['localized_name'] ?? $option['display_name'] ?? $option['name'] }}</dt>
                                        <dd class="font-bold tabular-nums text-content-primary">Rp {{ number_format($option['grand_total'], 0, ',', '.') }}</dd>
                                    </div>
                                </dl>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="flex justify-end border-t border-line px-5 py-4">
                    <dl class="w-full max-w-sm space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-content-secondary">{{ __('Subtotal') }}</dt>
                            <dd class="tabular-nums text-content-primary">Rp {{ number_format($proposal->subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-content-secondary">{{ __('Discount') }}</dt>
                            <dd class="tabular-nums text-content-primary">Rp {{ number_format($proposal->discount, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-content-secondary">{{ __('Tax') }}@if($taxPercent !== null) ({{ $taxPercent }}%)@endif</dt>
                            <dd class="tabular-nums text-content-primary">Rp {{ number_format($proposal->tax, 0, ',', '.') }}</dd>
                        </div>
                        @if($proposal->effectiveShippingCost() > 0)
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-content-secondary">{{ __('Shipping') }}</dt>
                                <dd class="tabular-nums text-content-primary">Rp {{ number_format($proposal->effectiveShippingCost(), 0, ',', '.') }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-4 border-t border-line pt-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Grand Total') }}</dt>
                            <dd class="text-lg font-extrabold tabular-nums text-content-primary">Rp {{ number_format($proposal->grand_total, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            @can('viewCost', \App\Models\Proposal::class)
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Internal Financials') }}</h2>
                    @if($proposal->hasCompleteCostData())
                        @php
                            $grossProfit = (float) $proposal->gross_profit;
                            $grossMargin = $proposal->gross_margin;
                            $profitLabel = $grossProfit > 0 ? __('PROFIT') : ($grossProfit < 0 ? __('LOSS') : __('BREAK EVEN'));
                            $profitColor = $grossProfit > 0 ? 'var(--success)' : ($grossProfit < 0 ? 'var(--danger)' : 'var(--text-tertiary)');
                        @endphp
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-xs font-medium text-content-tertiary">{{ __('Net Sales') }}</p>
                                <p class="mt-1 text-sm font-semibold tabular-nums text-content-primary">Rp {{ number_format($proposal->netSales(), 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-content-tertiary">{{ __('Total Cost') }}</p>
                                <p class="mt-1 text-sm font-semibold tabular-nums text-content-primary">Rp {{ number_format($proposal->total_cost, 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-content-tertiary">{{ __('Gross Profit') }}</p>
                                <p class="mt-1 text-lg font-bold tabular-nums" style="color: {{ $profitColor }}">Rp {{ number_format($grossProfit, 0, ',', '.') }}</p>
                                <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold uppercase tracking-wider"
                                      style="color: {{ $profitColor }}; background-color: color-mix(in srgb, {{ $profitColor }} 12%, transparent);">{{ $profitLabel }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-content-tertiary">{{ __('Gross Margin') }}</p>
                                <p class="mt-1 text-lg font-bold tabular-nums" style="color: {{ $profitColor }}">{{ $grossMargin === null ? '-' : number_format($grossMargin, 2) . '%' }}</p>
                            </div>
                        </div>
                        @if($proposal->items->contains(fn ($item) => $item->netBuyingPrice() !== null))
                            <details class="mt-4 border-t border-line pt-3">
                                <summary class="cursor-pointer text-xs font-semibold text-content-secondary">{{ __('Cost per item') }}</summary>
                                <ul class="mt-2 space-y-1 text-xs text-content-secondary">
                                    @foreach($proposal->items as $item)
                                        @php
                                            $itemNetCost = $item->netBuyingPrice();
                                            $itemLineTotal = $item->lineTotal();
                                            $itemMarginAmount = $itemNetCost !== null
                                                ? round($itemLineTotal - ((float) $item->quantity * $itemNetCost), 2)
                                                : null;
                                            $itemMarginPercent = $itemNetCost !== null && $itemLineTotal > 0
                                                ? round(($itemMarginAmount / $itemLineTotal) * 100, 2)
                                                : null;
                                        @endphp
                                        <li>
                                            {{ $item->description }}: Rp {{ number_format((float) $itemNetCost, 0, ',', '.') }} × {{ $item->quantity }}
                                            @if($itemMarginAmount !== null)
                                                · {{ __('Margin') }} Rp {{ number_format($itemMarginAmount, 0, ',', '.') }}
                                                ({{ $itemMarginPercent === null ? '-' : number_format($itemMarginPercent, 2).'%' }})
                                            @endif
                                            @if($item->target_margin_percent !== null)
                                                · {{ __('Target') }} {{ rtrim(rtrim(number_format((float) $item->target_margin_percent, 2, ',', '.'), '0'), ',') }}%
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    @else
                        <p class="mt-3 text-sm text-content-secondary">
                            {{ __('Profit calculation incomplete') }} - {{ __(':count item(s) do not have a cost price yet.', ['count' => $proposal->missingCostItemsCount()]) }}
                        </p>
                    @endif
                </section>
            @endcan

            @if($proposal->notes)
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Notes') }}</h2>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-relaxed text-content-secondary">{{ $proposal->notes }}</p>
                </section>
            @endif

            @if($proposal->internal_notes)
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 text-content-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 3h10a2 2 0 0 1 2 2v14l-4-3-4 3-4-3V5a2 2 0 0 1 2-2Z" />
                            <path d="M9 8h6M9 12h4" />
                        </svg>
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Internal Notes') }}</h2>
                    </div>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-relaxed text-content-secondary">{{ $proposal->internal_notes }}</p>
                </section>
            @endif

            @if($proposal->attachments->isNotEmpty())
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Quotation File') }}</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach($proposal->attachments as $file)
                            <li class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-content-primary">{{ $file->original_name }}</p>
                                    <p class="text-xs text-content-tertiary">
                                        {{ $file->humanSize() }} · {{ $file->uploader?->name ?? __('System') }}
                                        · {{ $file->created_at?->translatedFormat('d M Y H:i') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-file-preview :url="route('sales.proposals.attachments.preview', [$proposal, $file])"
                                                    :download="route('sales.proposals.attachments.download', [$proposal, $file])"
                                                    :name="$file->original_name" />
                                    <x-icon-button as="a" icon="download" href="{{ route('sales.proposals.attachments.download', [$proposal, $file]) }}" title="{{ __('Download') }}" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($revisionHistory->count() > 1)
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('Version History') }}</p>
                    <ul class="mt-3 space-y-2">
                        @foreach($revisionHistory as $version)
                            <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-700/40">
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-800 dark:text-slate-100">
                                        <span>{{ $version->revisionLabel() }}</span>
                                        <span class="truncate">{{ $version->proposal_number }}</span>
                                        @if($version->isLatest())
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ __('Current') }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        {{ \App\Models\Proposal::statusLabel($version->status) }}
                                        · {{ $version->created_at?->translatedFormat('d M Y H:i') }}
                                        · Rp {{ number_format((float) $version->grand_total, 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-icon-button as="a" icon="view" href="{{ $proposalShowRoute($version) }}" title="{{ __('View details') }}" />
                                    @if($version->pdf_path)
                                        <x-icon-button as="a" icon="download" href="{{ route('sales.proposals.pdf', $version) }}" title="{{ __('Download PDF') }}" />
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($proposal->versions->isNotEmpty())
                <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-content-secondary">{{ __('Revision History') }}</h2>
                    <ol class="mt-4 space-y-4">
                        @foreach($proposal->versions as $version)
                            <li class="relative flex gap-3">
                                <span class="mt-1.5 inline-flex h-2.5 w-2.5 shrink-0 rounded-full"
                                      style="background-color: {{ $loop->last ? 'var(--accent-600)' : 'var(--text-tertiary)' }};"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-content-primary">
                                        {{ $version->label ?? 'v'.$version->version }} · {{ $version->change_summary ?: __('Initial quotation') }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-content-tertiary">
                                        {{ $version->created_at?->translatedFormat('d M Y H:i') }} · {{ $version->changer?->name ?? __('System') }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-content-secondary">
                                        {{ __('Total') }}: Rp {{ number_format((float) $version->total_after, 0, ',', '.') }}
                                        @if($version->total_before !== null)
                                            · {{ __('Previous') }}: Rp {{ number_format((float) $version->total_before, 0, ',', '.') }}
                                        @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <section class="rounded-2xl border border-line bg-surface p-4 shadow-sm">
                <div class="flex flex-wrap items-center gap-2">
                <x-icon-button as="a" icon="view" href="{{ route('sales.proposals.preview', $proposal) }}" target="_blank" label="{{ __('Preview') }}" title="{{ __('Preview') }}" />
                @if($proposal->pdf_path)
                    <x-icon-button as="a" icon="download" href="{{ route('sales.proposals.pdf', $proposal) }}" label="{{ __('Download PDF') }}" title="{{ __('Download PDF') }}" />
                @endif
                @if($sheetUrl)
                    <x-icon-button as="a" icon="view" href="{{ $sheetUrl }}" target="_blank" rel="noopener" label="{{ __('Buka Spreadsheet') }}" title="{{ __('Buka Spreadsheet') }}" />
                @endif
                @if($isOwner && (in_array($proposal->status, ['draft', 'revision'], true) || ($proposal->status === 'ready' && (float) $proposal->grand_total <= 0)))
                    <x-icon-button as="a" icon="edit" href="{{ $proposalEditRoute($proposal) }}" label="{{ __('Edit') }}" title="{{ __('Edit') }}" />
                @endif
                @if($canRevise)
                    <form action="{{ route('sales.proposals.new-revision', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('A new revision number is created with a copy of these items. The current version is kept as history.') }}"
                          data-confirm-title="{{ __('Create a new revision?') }}"
                          data-confirm-tone="warning"
                          data-confirm-label="{{ __('Yes, create revision') }}">
                        @csrf
                        <x-icon-button type="submit" icon="edit" label="{{ __('New Revision') }}" title="{{ __('New Revision') }}" />
                    </form>
                @endif
                @if($isOwner && $proposal->status === 'draft')
                    <form action="{{ route('sales.proposals.ready', $proposal) }}" method="POST" class="inline">
                        @csrf
                        <x-icon-button type="submit" icon="sparkles" label="{{ __('Ready') }}" title="{{ __('Ready') }}" variant="solid" />
                    </form>
                    <form action="{{ route('sales.proposals.submit-technical', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('The draft is sent to the technical team for review.') }}"
                          data-confirm-title="{{ __('Submit this draft?') }}"
                          data-confirm-tone="success"
                          data-confirm-label="{{ __('Yes, submit draft') }}">
                        @csrf
                        <x-icon-button type="submit" icon="mail" label="{{ __('To Technical') }}" title="{{ __('To Technical') }}" />
                    </form>
                    <form action="{{ route('sales.proposals.cancel', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('The proposal is closed and cannot continue.') }}"
                          data-confirm-title="{{ __('Cancel this proposal?') }}"
                          data-confirm-tone="danger"
                          data-confirm-label="{{ __('Yes, cancel proposal') }}">
                        @csrf
                        <x-icon-button type="submit" icon="delete" label="{{ __('Cancel') }}" title="{{ __('Cancel') }}" />
                    </form>
                @endif
                @if($proposal->status === 'pending_technical')
                    <p class="text-sm text-purple-700 dark:text-purple-300">{{ __('Waiting for technical team adjustment.') }}</p>
                    @canany(['manage-technician', 'manage-admin'])
                        <form action="{{ route('sales.proposals.complete-technical', $proposal) }}" method="POST" class="inline">
                            @csrf
                            <x-icon-button type="submit" icon="sparkles" label="{{ __('Done & Ready') }}" title="{{ __('Done & Ready') }}" variant="solid" />
                        </form>
                        <form action="{{ route('sales.proposals.return-technical', $proposal) }}" method="POST" class="inline">
                            @csrf
                            <x-icon-button type="submit" icon="back" label="{{ __('Return') }}" title="{{ __('Return') }}" />
                        </form>
                    @endcanany
                @endif
                @if($isOwner && $proposal->status === 'ready')
                    <form action="{{ route('sales.proposals.send', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('The proposal status changes to sent and the customer can respond.') }}"
                          data-confirm-title="{{ __('Mark this proposal as sent?') }}"
                          data-confirm-tone="success"
                          data-confirm-label="{{ __('Yes, mark as sent') }}">
                        @csrf
                        <x-icon-button type="submit" icon="mail" label="{{ __('Mark as Sent') }}" title="{{ __('Mark as Sent (confirmation only, does not send email)') }}" variant="solid" />
                    </form>
                @endif
                @if($isOwner && in_array($proposal->status, ['ready', 'sent', 'viewed', 'accepted'], true) && ($wa = ($proposal->lead?->customer?->whatsapp ?: $proposal->contact_phone)))
                    @php
                        $waNumber = preg_replace('/\D/', '', $wa);
                        if (str_starts_with($waNumber, '0')) $waNumber = '62' . substr($waNumber, 1);
                        $waText = __('Halo, berikut penawaran *{number}* senilai Rp {total} (berlaku sampai {until}). PDF: {pdf}. Mohon konfirmasinya, terima kasih.', [
                            'number' => $proposal->proposal_number,
                            'total' => number_format($proposal->grand_total, 0, ',', '.'),
                            'until' => $proposal->valid_until?->format('d M Y') ?? '-',
                            'pdf' => route('sales.proposals.pdf', $proposal),
                        ]);
                    @endphp
                    <x-icon-button as="a" href="https://wa.me/{{ $waNumber }}?text={{ urlencode($waText) }}" target="_blank" rel="noopener"
                                   onclick="markProposalSent('{{ route('sales.proposals.sent-via', [$proposal, 'whatsapp']) }}')"
                                   label="{{ __('Send via WhatsApp') }}" title="{{ __('Send via WhatsApp') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" class="h-5 w-5" aria-hidden="true">
                            <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.87 9.87 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2m5.83 14.12c-.25.7-1.45 1.33-2.02 1.42-.52.08-1.17.12-1.89-.12-.44-.15-1-.39-1.71-.75-3.03-1.39-5-4.63-5.15-4.84-.15-.21-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.52.28-.3.61-.38.81-.38l.58.01c.19.01.44-.07.69.53.25.61.86 2.11.94 2.26.08.15.13.33.03.53-.1.2-.15.33-.3.51l-.45.53c-.15.15-.31.31-.13.61.18.3.8 1.32 1.71 2.14 1.18 1.06 2.17 1.39 2.48 1.55.3.15.48.13.66-.08l1.1-1.28c.2-.26.42-.22.71-.13.3.09 1.9.9 2.23 1.06.38.2.53.44.5.65-.27.69-.52.98-.73 1.23"/>
                        </svg>
                    </x-icon-button>
                @endif
                @if($isOwner && in_array($proposal->status, ['draft', 'pending_technical', 'ready', 'revision', 'sent', 'viewed', 'accepted'], true))
                    <x-icon-button icon="mail" label="{{ __('Draft Email') }}" title="{{ __('Draft Email') }}"
                                   x-on:click="$dispatch('open-modal', 'quotation-email-draft')" />
                @endif
                @if($isOwner && $proposal->status === 'sent')
                    <form action="{{ route('sales.proposals.viewed', $proposal) }}" method="POST" class="inline">
                        @csrf
                        <x-icon-button type="submit" icon="view" label="{{ __('Viewed') }}" title="{{ __('Viewed') }}" />
                    </form>
                @endif
                @if($isOwner && in_array($proposal->status, ['sent', 'viewed']))
                    <form action="{{ route('sales.proposals.revise', $proposal) }}" method="POST" class="inline">
                        @csrf
                        <x-icon-button type="submit" icon="edit" label="{{ __('Revision') }}" title="{{ __('Revision') }}" />
                    </form>
                    <form action="{{ route('sales.proposals.respond', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('The proposal is locked as accepted and the next step can continue.') }}"
                          data-confirm-title="{{ __('Mark as accepted by the customer?') }}"
                          data-confirm-tone="success"
                          data-confirm-label="{{ __('Yes, mark accepted') }}">
                        @csrf
                        <input type="hidden" name="decision" value="accepted">
                        <x-icon-button type="submit" icon="sparkles" label="{{ __('Jadi PO') }}" title="{{ __('Jadi PO') }}" variant="solid" />
                    </form>
                    <form action="{{ route('sales.proposals.respond', $proposal) }}" method="POST" class="inline"
                          data-confirm="{{ __('The proposal is closed as rejected.') }}"
                          data-confirm-title="{{ __('Mark as rejected by the customer?') }}"
                          data-confirm-tone="danger"
                          data-confirm-label="{{ __('Yes, mark rejected') }}">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <x-icon-button type="submit" icon="delete" label="{{ __('Tidak Jadi PO') }}" title="{{ __('Tidak Jadi PO') }}" />
                    </form>
                @endif
                @if($proposal->status === 'accepted')
                    @if($proposal->po_document_path)
                        <x-file-preview :url="route('sales.proposals.download-po', $proposal)"
                                        :download="route('sales.proposals.download-po', $proposal)"
                                        :name="basename($proposal->po_document_path)" />
                        <x-icon-button as="a" icon="download" href="{{ route('sales.proposals.download-po', $proposal) }}" label="{{ __('Download PO') }}" title="{{ __('Download PO') }}" />
                    @endif
                    @if($proposal->project)
                        <x-icon-button as="a" icon="project" href="{{ route('projects.show', $proposal->project) }}" label="{{ __('View Project') }}: {{ $proposal->project->project_name }}" title="{{ __('View Project') }}: {{ $proposal->project->project_name }}" />
                    @elseif($isOwner || auth()->user()->can('manage-admin') || auth()->user()->can('manage-sales-leads'))
                        <x-icon-button icon="add" label="{{ __('Convert to Project') }}" title="{{ __('Convert to Project') }}"
                                       onclick="document.getElementById('convert-modal').classList.remove('hidden')" />
                    @endif
                @endif
                </div>
            </section>

            {{-- Customer PO (pesanan pelanggan ke 3DY) — bukan Supplier PO --}}
            @if($proposal->status === 'accepted')
                @php
                    $poStatusClass = $proposal->isPoReturned()
                        ? 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'
                        : ($proposal->isPoVerified()
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                            : 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300');
                @endphp
                <div class="rounded-xl border border-slate-200 dark:border-slate-600 p-4 text-sm space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Customer PO') }}</p>
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $poStatusClass }}">{{ $proposal->purchasingStatusLabel() }}</span>
                    </div>
                    <p class="text-slate-500">{{ __('PO Number') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->po_number ?: '-' }}</span></p>
                    <p class="text-slate-500">{{ __('PO Date') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->po_date?->format('d M Y') ?? '-' }}</span></p>
                    <p class="text-slate-500">{{ __('Delivery Deadline') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->delivery_deadline?->format('d M Y') ?? '-' }}</span></p>
                    <p class="text-slate-500">{{ __('Delivery Address') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->delivery_address ?: '-' }}</span></p>
                    <p class="text-slate-500">{{ __('Payment Terms') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->paymentTermsSummary() }}</span></p>
                    @if($proposal->delivery_terms)
                        <p class="text-slate-500">{{ __('Delivery Terms') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->delivery_terms }}</span></p>
                    @endif
                    @if($proposal->warranty_terms)
                        <p class="text-slate-500">{{ __('Warranty Terms') }}: <span class="text-slate-800 dark:text-slate-100 font-medium">{{ $proposal->warranty_terms }}</span></p>
                    @endif

                    @if($proposal->isPoReturned())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200 my-2">
                            <p class="font-bold text-sm">⚠️ {{ __('Customer PO Returned by Admin') }}</p>
                            <p class="mt-1 font-medium">{{ __('Notes from Admin: ') }} <span class="font-normal">{{ $proposal->po_return_reason }}</span></p>
                            <p class="mt-1 text-slate-500 dark:text-slate-400">{{ __('Please revise or upload the corrected PO document below.') }}</p>
                        </div>
                    @endif

                    @if($isOwner)
                        <form action="{{ route('sales.proposals.upload-po', $proposal) }}" method="POST" enctype="multipart/form-data" class="mt-2 grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
                            @csrf
                            <div>
                                <label class="block text-xs text-slate-500 mb-1">{{ __('PO Number') }}</label>
                                <input type="text" name="po_number" value="{{ old('po_number', $proposal->po_number) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-500 mb-1">{{ __('PO Date') }}</label>
                                <input type="date" name="po_date" value="{{ old('po_date', $proposal->po_date?->format('Y-m-d')) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-500 mb-1">{{ __('Delivery Deadline') }}</label>
                                <input type="date" name="delivery_deadline" value="{{ old('delivery_deadline', $proposal->delivery_deadline?->format('Y-m-d')) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-500 mb-1">{{ __('Delivery Address') }}</label>
                                <input type="text" name="delivery_address" value="{{ old('delivery_address', $proposal->delivery_address) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                            </div>

                            <div class="md:col-span-4 grid grid-cols-1 md:grid-cols-5 gap-2 rounded-xl border border-slate-200 dark:border-slate-600 p-3">
                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">{{ __('Payment Scheme') }}</label>
                                    <select name="payment_scheme" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                        <option value="">{{ __('Not set yet') }}</option>
                                        @foreach(\App\Models\Proposal::PAYMENT_SCHEMES as $scheme)
                                            <option value="{{ $scheme }}" @selected(old('payment_scheme', $proposal->payment_scheme) === $scheme)>{{ \App\Models\Proposal::paymentSchemeLabel($scheme) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">{{ __('DP %') }}</label>
                                    <input type="number" name="dp_percent" min="1" max="99" step="0.01" value="{{ old('dp_percent', $proposal->dp_percent) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">{{ __('Term Days') }}</label>
                                    <input type="number" name="term_days" min="1" max="365" step="1" value="{{ old('term_days', $proposal->term_days) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">{{ __('Payment Terms Note') }}</label>
                                    <input type="text" name="payment_terms" maxlength="255" value="{{ old('payment_terms', $proposal->payment_terms) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">{{ __('Delivery Terms') }}</label>
                                    <input type="text" name="delivery_terms" maxlength="255" value="{{ old('delivery_terms', $proposal->delivery_terms) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                    <input type="text" name="warranty_terms" maxlength="255" value="{{ old('warranty_terms', $proposal->warranty_terms) }}" placeholder="{{ __('Warranty Terms') }}" class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                </div>
                            </div>

                            <div class="md:col-span-4 rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-2 bg-slate-50/50 dark:bg-slate-800/40">
                                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        @if($proposal->isPoReturned())
                                            <span class="text-red-600 dark:text-red-400 font-bold">⚠️ {{ __('Upload Revised PO Document') }}</span>
                                        @elseif($proposal->po_document_path)
                                            {{ __('Replace / Upload New PO Document (Optional)') }}
                                        @else
                                            {{ __('Upload Customer PO Document') }} <span class="text-red-500">*</span>
                                        @endif
                                    </label>
                                    @if($proposal->po_document_path)
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-slate-400">{{ __('Current File:') }}</span>
                                            <a href="{{ route('sales.proposals.download-po', $proposal) }}" class="text-xs font-semibold text-accent-600 dark:text-accent-400 hover:underline flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                {{ __('Download Current PO') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                                    <input type="file" name="po_file" {{ $proposal->po_document_path ? '' : 'required' }} accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                                           class="text-sm text-slate-500 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-950/60 dark:file:text-indigo-300">
                                    <x-icon-button type="submit" icon="upload"
                                        label="{{ $proposal->isPoReturned() ? __('Submit Revised PO') : ($proposal->po_document_path ? __('Save PO Changes') : __('Upload PO')) }}"
                                        title="{{ $proposal->isPoReturned() ? __('Submit Revised PO') : ($proposal->po_document_path ? __('Save PO Changes') : __('Upload PO')) }}" />
                                </div>
                                @if($proposal->isPoReturned())
                                    <p class="text-[11px] text-amber-600 dark:text-amber-400">{{ __('Uploading a revised document or updating the PO details will clear the return flag and send it back to Admin for verification.') }}</p>
                                @endif
                            </div>
                            @error('po_file') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('po_number') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('po_date') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('delivery_deadline') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('payment_scheme') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('dp_percent') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                            @error('term_days') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                        </form>
                    @endif
                </div>
            @endif

            @if($isOwner && $proposal->status === 'accepted' && !$proposal->project)
                @php
                    $handoffItems = [
                        ['label' => __('Customer PO document'), 'done' => filled($proposal->po_document_path)],
                        ['label' => __('Customer PO number'), 'done' => filled($proposal->po_number)],
                        ['label' => __('Payment terms'), 'done' => filled($proposal->payment_scheme)],
                        ['label' => __('Delivery deadline'), 'done' => filled($proposal->delivery_deadline)],
                        ['label' => __('Customer PO verified'), 'done' => $proposal->isPoVerified()],
                    ];
                    $handoffComplete = collect($handoffItems)->every(fn ($item) => $item['done']);
                @endphp
                <div class="mt-3 rounded-xl border border-slate-200 p-3 dark:border-slate-600">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Handoff checklist') }}</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach($handoffItems as $item)
                            <li class="flex items-center gap-2 {{ $item['done'] ? 'text-green-600 dark:text-green-400' : 'text-slate-500 dark:text-slate-300' }}">
                                @if($item['done'])
                                    <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                                @else
                                    <span class="inline-block h-2 w-2 shrink-0 rounded-full bg-slate-300 dark:bg-slate-500"></span>
                                @endif
                                {{ $item['label'] }}
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-xs text-slate-400">{{ __('All items must be complete before converting to a project.') }}</p>
                </div>

                <div id="convert-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-800 p-6 shadow-xl">
                        <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ __('Convert to Project') }}</h2>
                        <p class="text-sm text-slate-500 mt-1">{{ __('A new project will be created for the Technician division from this proposal.') }}</p>
                        <form action="{{ route('sales.proposals.convert', $proposal) }}" method="POST" class="mt-4 space-y-3">
                            @csrf
                            {{-- Ringkasan handover (FR-SALES-02) --}}
                            <div class="space-y-1 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-700/40">
                                <p><span class="text-slate-500 dark:text-slate-400">{{ __('Customer') }}:</span> <span class="font-medium text-slate-800 dark:text-slate-100">{{ $proposal->lead?->customer?->name ?? $proposal->customer ?? '-' }}</span></p>
                                <p><span class="text-slate-500 dark:text-slate-400">{{ __('Scope') }}:</span> <span class="font-medium text-slate-800 dark:text-slate-100">{{ \Illuminate\Support\Str::limit($proposal->lead?->kebutuhan ?? '-', 90) }}</span></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Project') }} <span class="text-red-500">*</span></label>
                                <input type="text" name="project_name" value="{{ old('project_name', $suggestedProjectName ?? '') }}" required maxlength="150"
                                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                <p class="mt-1 text-xs text-slate-400">{{ __('Nomor quotation tetap tersimpan sebagai referensi, tidak dimasukkan ke nama project.') }}</p>
                                @error('project_name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Jenis Pekerjaan') }} <span class="text-red-500">*</span></label>
                                <select name="work_type_id" required class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                    <option value="">{{ __('Select...') }}</option>
                                    @foreach($workTypes as $wt)
                                        <option value="{{ $wt->id }}">{{ $wt->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Start Date') }}</label>
                                <input type="date" name="start_date" value="{{ now()->format('Y-m-d') }}"
                                       class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('PIC Engineer') }}</label>
                                <select name="teknisi_user_id" class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">
                                    <option value="">{{ __('No engineer yet (Unassigned)') }}</option>
                                    @foreach($technicians as $tech)
                                        <option value="{{ $tech->id }}" {{ (string) old('teknisi_user_id') === (string) $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-400">{{ __('The lead engineer can assign this later.') }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Support Technicians') }}</label>
                                <div class="grid max-h-32 grid-cols-2 gap-1.5 overflow-y-auto rounded-xl border border-slate-200 p-2 dark:border-slate-600">
                                    @forelse($technicians as $tech)
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                            <input type="checkbox" name="support_user_ids[]" value="{{ $tech->id }}"
                                                   class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                                   {{ in_array((string) $tech->id, array_map('strval', (array) old('support_user_ids', [])), true) ? 'checked' : '' }}>
                                            {{ $tech->name }}
                                        </label>
                                    @empty
                                        <p class="text-xs text-slate-400">{{ __('No engineers available.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="space-y-2 py-1">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="requires_delivery" value="1" checked class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                                    <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">{{ __('Requires Physical Delivery (Goods Delivery Note)') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="requires_installation" value="1" checked class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                                    <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">{{ __('Requires Field Installation / Technician Work') }}</span>
                                </label>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Notes for Technician (optional)') }}</label>
                                <textarea name="notes" rows="2" placeholder="{{ __('Anything the technician should know before starting...') }}"
                                          class="w-full rounded-xl border-slate-300 focus:border-accent-500 focus:ring-accent-500 dark:bg-slate-800 dark:border-slate-600">{{ old('notes') }}</textarea>
                                @error('notes') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" onclick="document.getElementById('convert-modal').classList.add('hidden')"
                                        class="group relative overflow-hidden px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium transition-all duration-300 hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95 text-center">
                                    {{ __('Cancel') }}
                                    <span class="pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full" aria-hidden="true"></span>
                                </button>
                                @if($handoffComplete)
                                    <x-icon-button type="submit" icon="add" label="{{ __('Convert to Project') }}" title="{{ __('Convert to Project') }}" />
                                @else
                                    <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-sm font-medium text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500"
                                          title="{{ __('Complete the handoff checklist first.') }}">
                                        {{ __('Convert to Project') }}
                                    </span>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-modal name="quotation-email-draft" maxWidth="2xl" focusable :show="$errors->hasAny(['email', 'subject', 'message'])">
            <div
                x-data="{
                    url: @js(route('sales.proposals.email-draft', $proposal)),
                    loading: false,
                    loaded: @js($errors->hasAny(['email', 'subject', 'message'])),
                    failed: false,
                    to: @js(old('email', $emailDraft['to'] ?? ($proposal->contact_email ?: $proposal->lead?->customer?->picEmail() ?: ''))),
                    subject: @js(old('subject', $emailDraft['subject'] ?? ('Quotation '.$proposal->proposal_number))),
                    body: @js(old('message', $emailDraft['body'] ?? '')),
                    pdfUrl: @js($proposal->pdf_path ? route('sales.proposals.pdf', $proposal) : null),
                    copied: false,
                    async load() {
                        if (this.loading || this.loaded) {
                            return;
                        }

                        this.loading = true;
                        this.failed = false;

                        try {
                            const response = await fetch(this.url, {
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });

                            if (!response.ok) {
                                throw new Error('failed');
                            }

                            const draft = await response.json();
                            this.to = draft.to || this.to;
                            this.subject = draft.subject || this.subject;
                            this.body = draft.body || '';
                            this.pdfUrl = draft.pdf_url || null;
                            this.loaded = true;
                        } catch (error) {
                            this.failed = true;
                        } finally {
                            this.loading = false;
                        }
                    },
                    copy() {
                        const done = () => {
                            this.copied = true;
                            setTimeout(() => { this.copied = false; }, 2000);
                        };

                        if (navigator.clipboard && window.isSecureContext) {
                            navigator.clipboard.writeText(this.body).then(done).catch(() => {});
                            return;
                        }

                        const area = document.createElement('textarea');
                        area.value = this.body;
                        area.style.position = 'fixed';
                        area.style.opacity = '0';
                        document.body.appendChild(area);
                        area.select();

                        try {
                            document.execCommand('copy');
                            done();
                        } catch (error) {
                            // Clipboard tidak tersedia: biarkan user salin manual.
                        }

                        document.body.removeChild(area);
                    },
                    openMailApp() {
                        const href = 'mailto:' + this.to
                            + '?subject=' + encodeURIComponent(this.subject)
                            + '&body=' + encodeURIComponent(this.body);

                        window.location.href = href;
                    },
                    async retry() {
                        this.loaded = false;
                        this.failed = false;
                        await this.load();
                    },
                }"
                x-init="if (@js(request()->boolean('email'))) $dispatch('open-modal', 'quotation-email-draft')"
                x-on:open-modal.window="if ($event.detail === 'quotation-email-draft') load()"
            >
                <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
                    <div class="min-w-0">
                        <h3 class="font-outfit text-lg font-semibold text-content-primary">{{ __('Draft Email') }}</h3>
                        <p class="mt-1 text-xs text-content-secondary">{{ __('The official quotation PDF for this company is attached automatically.') }}</p>
                    </div>
                    <button type="button" x-on:click="$dispatch('close-modal', 'quotation-email-draft')"
                            class="rounded-xl p-2 text-content-tertiary transition-colors hover:bg-surface-elevated hover:text-content-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500/40"
                            title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form action="{{ route('sales.proposals.send-email', $proposal) }}" method="POST">
                    @csrf
                    <div class="px-6 py-5">
                        <div x-show="loading" x-cloak class="space-y-3" aria-hidden="true">
                            <div class="h-10 animate-pulse rounded-xl bg-surface-elevated"></div>
                            <div class="h-10 animate-pulse rounded-xl bg-surface-elevated"></div>
                            <div class="h-40 animate-pulse rounded-xl bg-surface-elevated"></div>
                        </div>

                        <div x-show="!loading && failed" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/40 dark:bg-red-500/10 dark:text-red-300">
                            <p>{{ __('The email draft could not be loaded.') }}</p>
                            <button type="button" x-on:click="retry()" class="mt-2 font-semibold underline">{{ __('Try again') }}</button>
                        </div>

                        <div x-show="!loading && !failed" x-cloak class="space-y-4">
                            <div>
                                <label for="email-draft-to" class="block text-xs font-medium text-content-secondary">{{ __('Recipient') }}</label>
                                <input id="email-draft-to" type="email" name="email" required x-model="to" autocomplete="off"
                                       value="{{ old('email', $emailDraft['to'] ?? ($proposal->contact_email ?: $proposal->lead?->customer?->picEmail() ?: '')) }}"
                                       class="mt-1 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-content-primary focus:border-accent-500 focus:outline-none focus:ring-2 focus:ring-accent-500/30 dark:bg-slate-800">
                                <x-input-error class="mt-1" :messages="$errors->get('email')" />
                            </div>

                            <div>
                                <label for="email-draft-subject" class="block text-xs font-medium text-content-secondary">{{ __('Subject') }}</label>
                                <input id="email-draft-subject" type="text" name="subject" maxlength="255" x-model="subject" autocomplete="off"
                                       value="{{ old('subject', $emailDraft['subject'] ?? ('Quotation '.$proposal->proposal_number)) }}"
                                       class="mt-1 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-content-primary focus:border-accent-500 focus:outline-none focus:ring-2 focus:ring-accent-500/30 dark:bg-slate-800">
                                <x-input-error class="mt-1" :messages="$errors->get('subject')" />
                            </div>

                            <div>
                                <label for="email-draft-body" class="block text-xs font-medium text-content-secondary">{{ __('Message') }}</label>
                                <textarea id="email-draft-body" name="message" x-model="body" rows="12"
                                          class="mt-1 w-full rounded-xl border border-line bg-white px-3 py-2 text-sm leading-relaxed text-content-primary focus:border-accent-500 focus:outline-none focus:ring-2 focus:ring-accent-500/30 dark:bg-slate-800">{{ old('message', $emailDraft['body'] ?? '') }}</textarea>
                                <x-input-error class="mt-1" :messages="$errors->get('message')" />
                            </div>

                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-line bg-surface-elevated px-4 py-3">
                                <template x-if="pdfUrl">
                                    <a :href="pdfUrl" class="inline-flex items-center gap-2 text-sm font-semibold text-accent-700 hover:underline dark:text-accent-300">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        {{ __('Download PDF') }}
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-6 py-4">
                        <x-secondary-button type="button" x-on:click="copy()" x-bind:disabled="loading || failed">
                            <span x-show="!copied">{{ __('Copy') }}</span>
                            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                        </x-secondary-button>
                        <x-secondary-button type="button" x-on:click="openMailApp()" x-bind:disabled="loading || failed">
                            {{ __('Open Email App') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" x-bind:disabled="loading || failed">
                            {{ __('Send Email') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    @once
    <script>
        /**
         * Tandai quotation terkirim lewat kanal (WhatsApp/email) tanpa
         * menghalangi link yang sedang dibuka (WA/mailto).
         */
        function markProposalSent(url) {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;

            fetch(url, {
                method: 'POST',
                keepalive: true,
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            }).then((response) => {
                if (response.ok) {
                    setTimeout(() => window.location.reload(), 600);
                }
            }).catch(() => {});
        }
    </script>
    @endonce
</x-app-layout>
