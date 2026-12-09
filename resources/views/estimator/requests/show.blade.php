<x-app-layout>
    @php
        $backUrl ??= route('estimator.requests.index');
        $itemStatusColors = [
            'pending' => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
            'answered' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300',
            'revision' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
            'accepted' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        ];
        $canAnswer = auth()->user()->can('answer', $estimatorRequest);
        $isEstimator = auth()->user()->can('manage-price-requests');
        $formOpen = $canAnswer && ! in_array($estimatorRequest->status, ['answered', 'completed'], true);
        $itemSuppliers = $estimatorRequest->items->pluck('supplier')->filter()->unique('id')->values();
        $contactSuppliers = $isEstimator
            ? ($itemSuppliers->isNotEmpty() ? $itemSuppliers : $allSuppliers)
            : collect();
        $ptGroup = $estimatorRequest->customer?->pt_group;
        $ptColor = $ptGroup
            ? (\App\Models\Lead::PT_COLORS[$ptGroup] ?? 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200')
            : null;
        $supplierOptions = $allSuppliers->map(fn ($supplier) => [
            'value' => (string) $supplier->id,
            'label' => $supplier->name.($supplier->contact_person ? ' · '.$supplier->contact_person : ''),
        ])->values()->all();
        $stockOptions = [
            ['value' => 'ready', 'label' => __('Ready')],
            ['value' => 'indent', 'label' => __('Indent')],
        ];
        $productCategoryOptions = [
            'barang' => __('Barang'),
            'jasa' => __('Services'),
            'software' => __('Software'),
        ];
        $keepDates = [
            '3d' => now()->timezone('Asia/Jakarta')->addDays(3)->format('Y-m-d'),
            '7d' => now()->timezone('Asia/Jakarta')->addDays(7)->format('Y-m-d'),
            '14d' => now()->timezone('Asia/Jakarta')->addDays(14)->format('Y-m-d'),
            '1m' => now()->timezone('Asia/Jakarta')->addMonth()->format('Y-m-d'),
        ];
        $waItemLines = $estimatorRequest->items->values()->map(function ($it, $idx) {
            $qty = rtrim(rtrim(number_format((float) $it->quantity, 2, '.', ''), '0'), '.');

            return ($idx + 1).'. '.$it->description.' - '.$qty.' '.$it->unit;
        })->implode("\n");
        $estimatorName = auth()->user()->name;
        $waSuppliers = $allSuppliers->map(fn ($s) => [
            'id' => (string) $s->id,
            'name' => $s->name,
            'contact' => $s->contact_person ?: $s->name,
            'phone' => preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', (string) $s->phone)),
        ])->values()->all();
        $firstPhoneSupplier = collect($waSuppliers)->first(fn ($supplier) => $supplier['phone'] !== '');
        $defaultWaSupplierId = (string) (
            $estimatorRequest->items->pluck('supplier_id')->filter()->first()
            ?? ($firstPhoneSupplier['id'] ?? null)
            ?? ($waSuppliers[0]['id'] ?? '')
        );
    @endphp

    <div>
        <div class="mb-6 flex flex-col items-start gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">{{ __('Product Price Request') }}</h1>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">#{{ $estimatorRequest->id }}</span>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ \App\Models\EstimatorRequest::statusColor($estimatorRequest->status) }}">
                        {{ \App\Models\EstimatorRequest::statusLabel($estimatorRequest->status) }}
                    </span>
                </div>
                <p class="mt-2 flex flex-wrap items-center gap-1.5 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Customer') }}:
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $estimatorRequest->customer?->name ?? '-' }}</span>
                    @if($ptGroup)
                        <span class="inline-flex rounded-lg px-2 py-0.5 text-[11px] font-semibold {{ $ptColor }}">{{ $ptGroup }}</span>
                    @endif
                </p>
            </div>
            <div class="flex w-full justify-end sm:w-auto">
                <x-back-button :href="$backUrl" />
            </div>
        </div>

        @if($estimatorRequest->status === 'revision')
            <section class="mb-4 overflow-hidden rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-sm dark:border-amber-700/70 dark:bg-amber-950/40" aria-labelledby="estimator-revision-title">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300" aria-hidden="true">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a2.25 2.25 0 002.01 3h16.34a2.25 2.25 0 002.01-3L13.71 3.86a2.25 2.25 0 00-3.42 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="estimator-revision-title" class="text-base font-bold text-amber-900 dark:text-amber-200">
                            {{ $canAnswer ? __('Revision Required') : __('Revision Sent') }}
                        </h2>
                        <p class="mt-1 text-sm text-amber-800 dark:text-amber-200/90">
                            {{ $canAnswer
                                ? __('Sales asked for a revision. Update the prices below, then send them again.')
                                : __('Waiting for Estimator to update the prices.') }}
                        </p>
                        @if($estimatorRequest->revision_reason)
                            <blockquote class="mt-3 rounded-xl border border-amber-200 bg-white/70 px-4 py-3 text-sm leading-6 text-amber-900 dark:border-amber-800/60 dark:bg-slate-900/40 dark:text-amber-100">
                                {{ $estimatorRequest->revision_reason }}
                            </blockquote>
                        @endif
                        @if($estimatorRequest->revision_requested_at)
                            <p class="mt-2 text-xs text-amber-700 dark:text-amber-300/80">
                                {{ __('Requested :time', ['time' => $estimatorRequest->revision_requested_at->timezone('Asia/Jakarta')->format('d M Y, H:i')]) }}
                            </p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-600 dark:bg-slate-800 sm:p-6" aria-labelledby="estimator-request-details">
            <h2 id="estimator-request-details" class="mb-4 text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Request Details') }}</h2>

            <div class="grid grid-cols-1 items-start gap-3 md:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-600 dark:bg-slate-700/50">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-300">{{ __('Requested by') }}</p>
                    <div class="mt-2 flex items-center gap-3">
                        @if($estimatorRequest->requester)
                            <x-user-avatar :user="$estimatorRequest->requester" size="w-11 h-11" text="text-sm" :clickable="false" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ $estimatorRequest->requester->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $estimatorRequest->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-' }}</p>
                            </div>
                        @else
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-200 text-slate-500 dark:bg-slate-600 dark:text-slate-300" aria-hidden="true">?</span>
                            <p class="font-semibold text-slate-700 dark:text-slate-200">-</p>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-600 dark:bg-slate-700/50">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-300">{{ __('Estimator') }}</p>
                    <div class="mt-2 flex items-center gap-3">
                        @if($estimatorRequest->handler)
                            <x-user-avatar :user="$estimatorRequest->handler" size="w-11 h-11" text="text-sm" color="green" :clickable="false" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ $estimatorRequest->handler->name }}</p>
                                @if($estimatorRequest->completed_at)
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Completed') }}: {{ $estimatorRequest->completed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</p>
                                @else
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('Handling this request') }}</p>
                                @endif
                            </div>
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full border border-dashed border-slate-300 bg-white text-slate-400 dark:border-slate-500 dark:bg-slate-800" aria-hidden="true">
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                            </span>
                            <p class="text-xs italic text-slate-500 dark:text-slate-400">{{ __('Not assigned yet') }}</p>
                        @endif
                    </div>
                </div>
            </div>

            @if($estimatorRequest->project || $estimatorRequest->proposal)
                <div class="mt-4 flex flex-wrap gap-4 text-sm">
                    @if($estimatorRequest->project)
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Project') }}: <span class="font-medium text-slate-800 dark:text-slate-100">{{ $estimatorRequest->project->project_name }}</span></span>
                    @endif
                    @if($estimatorRequest->proposal)
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Quotation') }}: <span class="font-medium text-slate-800 dark:text-slate-100">{{ $estimatorRequest->proposal->proposal_number }}</span></span>
                    @endif
                </div>
            @endif

            @if($estimatorRequest->notes)
                <div class="mt-4 border-t border-slate-200 pt-4 dark:border-slate-600">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Notes') }}</p>
                    <p class="mt-1 whitespace-pre-wrap text-sm leading-6 text-slate-700 dark:text-slate-200">{{ $estimatorRequest->notes }}</p>
                </div>
            @endif

            @if($estimatorRequest->attachment_path)
                @php
                    $attachmentExtension = strtoupper(pathinfo($estimatorRequest->attachment_path, PATHINFO_EXTENSION));
                @endphp
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-600">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300" aria-hidden="true">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5A3.375 3.375 0 0010.125 2.25H8.25m0 11.25h7.5m-7.5 3h4.5m-9 3h13.5a1.5 1.5 0 001.5-1.5V6.75a1.5 1.5 0 00-1.5-1.5H8.25a1.5 1.5 0 00-1.5 1.5v13.5a1.5 1.5 0 001.5 1.5z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="min-w-0 break-all text-sm font-medium text-slate-800 dark:text-slate-100">
                                {{ $estimatorRequest->attachment_name ?: __('Old file name not recorded') }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $attachmentExtension ?: __('File') }}
                                @if($estimatorRequest->attachment_size)
                                    &middot; {{ \Illuminate\Support\Number::fileSize($estimatorRequest->attachment_size) }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <x-icon-button as="a" icon="download" href="{{ route('estimator.requests.attachment', $estimatorRequest) }}" label="{{ __('Download Attachment') }}" title="{{ __('Download Attachment') }}" />
                </div>
            @endif
        </section>

        <section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-600 dark:bg-slate-800"
                 x-data="{
                     editing: {{ $formOpen ? 'true' : 'false' }},
                     sending: false,
                     waSuppliers: @js($waSuppliers),
                     waSupplierId: @js($defaultWaSupplierId),
                     waItems: @js($waItemLines),
                     estimatorName: @js($estimatorName),
                     waUrl() {
                         const sup = this.waSuppliers.find(s => String(s.id) === String(this.waSupplierId));
                         const name = sup ? sup.contact : 'Supplier';
                         const phone = sup && sup.phone ? sup.phone : '';
                         const msg = `Halo ${name}, saya ${this.estimatorName} dari 3DY. Mau cek stok dan harga modal untuk barang berikut ya:\n${this.waItems}\nApakah ready stok atau indent? Dan harga ini bisa di-keep sampai kapan ya? Terima kasih.`;
                         return `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
                     }
                 }" aria-labelledby="estimator-requested-items">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-700/60">
                <h2 id="estimator-requested-items" class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Requested Items') }}</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ trans_choice(':count item|:count items', $estimatorRequest->items->count(), ['count' => $estimatorRequest->items->count()]) }}</span>
                    @if($canAnswer)
                        <x-icon-button type="button" icon="calendar" label="{{ __('Apply Valid Until to All') }}"
                                       title="{{ __('Copy the first item valid until to all items') }}"
                                       x-show="editing" onclick="copyFirstValidUntilToAll()" />
                    @endif
                    @if($canAnswer && $estimatorRequest->status === 'answered')
                        <button type="button" x-on:click="editing = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-slate-200 bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/80 hover:border-slate-600 rounded-lg transition-colors">
                            <x-icon name="edit" class="h-3.5 w-3.5 text-slate-400" />
                            {{ __('Edit Prices') }}
                        </button>
                    @endif
                </div>
            </div>

            @if($canAnswer && ! $formOpen && in_array($estimatorRequest->status, ['answered', 'completed'], true))
                <div class="flex items-center gap-3 px-4 py-3 bg-emerald-500/[0.07] border-y border-emerald-500/15 text-sm text-emerald-700 dark:text-emerald-300/90">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m8.5 12.3 2.4 2.4 4.8-5" />
                    </svg>
                    <p>
                        {{ __('Prices have been submitted to Sales. Click') }}
                        <span class="font-medium text-emerald-700 dark:text-emerald-200">{{ __('Edit Prices') }}</span>
                        {{ __('if you need to make changes.') }}
                    </p>
                </div>
            @endif

            @if($canAnswer)
                <div x-show="editing" x-cloak style="{{ $formOpen ? '' : 'display: none' }}"
                     class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 bg-emerald-50/60 px-5 py-3 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-emerald-900 dark:text-emerald-200">{{ __('Ask Supplier via WhatsApp') }}</p>
                        <p class="text-sm text-emerald-700 dark:text-emerald-300/80">{{ __('Choose a distributor to open a ready-to-send WhatsApp message with all requested items. This only opens WhatsApp and does not fill the table.') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="min-w-[240px]" @change="waSupplierId = $event.target.value">
                            <x-glide-select name="wa_supplier_id" :options="$supplierOptions" :value="$defaultWaSupplierId"
                                            :label="__('Supplier')" :placeholder="__('Select supplier')" size="field" :menu-width="280"
                                            searchable :search-placeholder="__('Search supplier...')" />
                        </div>
                        <x-icon-button as="a" icon="whatsapp" x-bind:href="waUrl()" target="_blank" rel="noopener" label="{{ __('Ask Supplier via WhatsApp') }}" title="{{ __('Ask Supplier via WhatsApp') }}" />
                    </div>
                </div>

                <form action="{{ route('estimator.requests.answer', $estimatorRequest) }}" method="POST"
                      x-show="editing" x-cloak data-no-loader @submit="sending = true"
                      data-confirm="{{ __('These prices will be sent to Sales for review. Sales can still ask for a revision.') }}"
                      data-confirm-title="{{ __('Send prices to Sales?') }}"
                      data-confirm-tone="info"
                      data-confirm-label="{{ __('Yes, send prices') }}"
                      data-confirm-details="{{ json_encode([
                          ['label' => __('Customer'), 'value' => $estimatorRequest->customer?->name ?? '-'],
                          ['label' => __('Request'), 'value' => '#'.$estimatorRequest->id],
                          ['label' => __('Items'), 'value' => $estimatorRequest->items->count()],
                      ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}"
                      style="{{ $formOpen ? '' : 'display: none' }}">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 uppercase tracking-wider text-slate-500 dark:bg-slate-900/40 dark:text-slate-400">
                                <tr>
                                    <th class="px-5 py-3 text-center">{{ __('Item') }}</th>
                                    <th class="px-5 py-3 text-center">{{ __('Supplier') }}</th>
                                    <th class="border-l border-slate-200 px-5 py-3 text-center dark:border-slate-700/70">{{ __('Cost') }}</th>
                                    <th class="px-5 py-3 text-center">{{ __('Stock') }}</th>
                                    <th class="px-5 py-3 text-center">{{ __('Warranty') }}</th>
                                    <th class="px-5 py-3 text-center">{{ __('Valid Until') }}</th>
                                    <th class="px-5 py-3 text-center">{{ __('Note') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                @foreach($estimatorRequest->items as $index => $item)
                                    @php
                                        $lastLog = $item->product?->latestCostLog;
                                        $lastLogPayload = $lastLog ? [
                                            'supplier_id' => $lastLog->supplier_id ? (string) $lastLog->supplier_id : '',
                                            'price' => (float) ($lastLog->price_entered ?? $lastLog->price),
                                            'price_includes_tax' => (bool) $lastLog->price_includes_tax,
                                            'stock_status' => $lastLog->stock_status ?: 'ready',
                                            'stock_eta' => $lastLog->stock_eta ?: '',
                                            'warranty_info' => $lastLog->warranty_info ?: '',
                                            'valid_until' => $lastLog->valid_until && ! $lastLog->valid_until->isPast() ? $lastLog->valid_until->format('Y-m-d') : '',
                                        ] : null;
                                        $supplierValue = old("items.{$index}.supplier_id", $item->supplier_id);
                                        $priceValue = old("items.{$index}.price", $item->price);
                                        $stockValue = old("items.{$index}.stock_status", $item->stock_status) ?: 'ready';
                                        $etaValue = old("items.{$index}.stock_eta", $item->stock_eta);
                                    @endphp
                                    <tr class="align-top" data-estimator-row data-qty="{{ $item->quantity }}">
                                        <td class="min-w-[250px] px-5 py-4 text-left">
                                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                            <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $item->description }}</p>
                                            <p class="mt-0.5 text-[11px] text-slate-400">{{ $item->product?->sku ?: '-' }} &middot; {{ $item->quantity }} {{ $item->unit }}</p>
                                            @if($item->notes)<p class="mt-0.5 text-[11px] text-slate-400">{{ $item->notes }}</p>@endif
                                            @if($lastLog)
                                                <div class="mt-2 w-full max-w-xs rounded-xl border border-teal-200 bg-teal-50/70 p-2.5 text-xs leading-5 text-teal-900 dark:border-teal-800/60 dark:bg-teal-950/30 dark:text-teal-200">
                                                    <p class="font-semibold break-words">
                                                        {{ __('Last price') }}: Rp {{ number_format((float) $lastLog->price, 0, ',', '.') }}
                                                    </p>
                                                    @if($lastLog->supplier)
                                                        <p class="mt-0.5 text-[11px] text-teal-700 dark:text-teal-300">{{ $lastLog->supplier->name }}</p>
                                                    @endif
                                                    @if($lastLog->valid_until)
                                                        <p class="mt-0.5 text-[11px] text-teal-700 dark:text-teal-300">
                                                            {{ __('Valid until :date', ['date' => $lastLog->valid_until->format('d M Y')]) }}
                                                        </p>
                                                    @endif
                                                    <button type="button" onclick="useLastPrice({{ $index }}, @js($lastLogPayload))"
                                                            class="mt-2 inline-flex w-full items-center justify-center gap-1 rounded-xl bg-teal-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-teal-700 active:scale-95 sm:w-auto">
                                                        {{ __('Use Last Price') }}
                                                    </button>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-left">
                                            <div class="min-w-[190px]" data-glide-field="supplier">
                                                <x-glide-select :name="'items['.$index.'][supplier_id]'"
                                                                :options="$supplierOptions"
                                                                :value="$supplierValue"
                                                                :label="__('Supplier')"
                                                                :placeholder="__('Select supplier')"
                                                                :error="$errors->first('items.'.$index.'.supplier_id')"
                                                                size="field" :menu-width="280"
                                                                searchable :search-placeholder="__('Search supplier...')" required />
                                            </div>
                                        </td>
                                        <td class="border-l border-slate-100 px-5 py-4 text-right dark:border-slate-700/60">
                                            <x-rupiah-input :name="'items['.$index.'][price]'" :value="$priceValue"
                                                            wrapper-class="min-w-[220px]" :aria-label="__('Cost')" required />
                                            <label class="mt-2 flex w-full max-w-[260px] items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-[11px] font-medium text-slate-600 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-300">
                                                <input type="checkbox" name="items[{{ $index }}][price_includes_tax]" value="1"
                                                       @checked((bool) old("items.{$index}.price_includes_tax", $item->price_includes_tax))
                                                       class="mt-0.5 rounded border-slate-300 text-accent-600 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                <span>
                                                    <span class="block font-semibold">{{ __('Price includes VAT') }}</span>
                                                    <span class="block text-[10px] font-normal text-slate-400">{{ __('Tick this if the supplier price already includes VAT.') }}</span>
                                                </span>
                                            </label>
                                        </td>
                                        <td class="px-5 py-4 text-center">
                                            <div class="mx-auto w-full max-w-[150px]" data-glide-field="stock" @change="toggleStockEtaFromEvent($event)">
                                                <x-glide-select :name="'items['.$index.'][stock_status]'"
                                                                :options="$stockOptions"
                                                                :value="$stockValue"
                                                                :label="__('Stock')"
                                                                :placeholder="__('Stock')"
                                                                size="field" required />
                                            </div>
                                            <div data-stock-eta class="{{ $stockValue === 'indent' ? '' : 'hidden' }} mt-1.5">
                                                <input type="text" name="items[{{ $index }}][stock_eta]" maxlength="100" value="{{ $etaValue }}" placeholder="{{ __('e.g. 2-3 weeks') }}" @disabled($stockValue !== 'indent')
                                                       class="h-10 w-full max-w-[150px] rounded-xl border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 text-left">
                                            <input type="text" name="items[{{ $index }}][warranty_info]" maxlength="255" required data-field-label="{{ __('Warranty') }}" value="{{ old("items.{$index}.warranty_info", $item->warranty_info) }}" placeholder="{{ __('e.g. 1 year distributor') }}"
                                                   class="h-10 w-full min-w-[170px] rounded-xl border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                                        </td>
                                        <td class="px-5 py-4 text-center">
                                            <input type="date" name="items[{{ $index }}][valid_until]" value="{{ old("items.{$index}.valid_until", $item->valid_until?->format('Y-m-d')) }}"
                                                   class="mx-auto h-10 w-full max-w-[170px] rounded-xl border-slate-300 text-sm text-slate-900 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                            <div class="mt-1.5 flex flex-wrap justify-center gap-1">
                                                <button type="button" onclick="setKeepDate({{ $index }}, '{{ $keepDates['3d'] }}')" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 transition hover:border-accent-500 hover:bg-accent-50 hover:text-accent-700 active:scale-95 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">{{ __('+3 Days') }}</button>
                                                <button type="button" onclick="setKeepDate({{ $index }}, '{{ $keepDates['7d'] }}')" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 transition hover:border-accent-500 hover:bg-accent-50 hover:text-accent-700 active:scale-95 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">{{ __('+1 Week') }}</button>
                                                <button type="button" onclick="setKeepDate({{ $index }}, '{{ $keepDates['14d'] }}')" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 transition hover:border-accent-500 hover:bg-accent-50 hover:text-accent-700 active:scale-95 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">{{ __('+2 Weeks') }}</button>
                                                <button type="button" onclick="setKeepDate({{ $index }}, '{{ $keepDates['1m'] }}')" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 transition hover:border-accent-500 hover:bg-accent-50 hover:text-accent-700 active:scale-95 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">{{ __('+1 Month') }}</button>
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 text-left">
                                            <input type="text" name="items[{{ $index }}][notes]" maxlength="255" value="{{ old("items.{$index}.notes", $item->notes) }}" placeholder="{{ __('Vendor / MOQ note') }}"
                                                   class="h-10 w-full min-w-[160px] rounded-xl border-slate-300 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500">
                                        </td>
                                    </tr>
                                    @unless($item->product_id)
                                        @php
                                            $productMode = old("items.{$index}.product_mode", 'new');
                                            // Item jasa biasanya tidak punya brand; default kategori jasa
                                            // agar Estimator tidak diminta mengisi brand.
                                            $defaultCategory = old(
                                                "items.{$index}.product.category",
                                                stripos(ltrim((string) $item->description), 'jasa') === 0 ? 'jasa' : 'barang'
                                            );
                                        @endphp
                                        <tr class="bg-slate-50/70 dark:bg-slate-900/30"
                                            x-data="{ mode: @js($productMode) }">
                                            <td colspan="7" class="px-5 pb-5 pt-1 text-left">
                                                <div class="rounded-xl border border-dashed border-accent-300 bg-white p-4 dark:border-accent-700/60 dark:bg-slate-900/50">
                                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <p class="text-xs font-bold uppercase tracking-wider text-accent-700 dark:text-accent-300">{{ __('Not in pricelist yet') }}</p>
                                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('This item will be added to the pricelist when you send the prices.') }}</p>
                                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Goods and software need a brand. Services can be saved without a brand.') }}</p>
                                                        </div>
                                                        <div class="flex shrink-0 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-600 dark:bg-slate-800">
                                                            <label class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                                                   :class="mode === 'new' ? 'bg-white text-accent-700 shadow-sm dark:bg-slate-700 dark:text-accent-300' : 'text-slate-500 dark:text-slate-400'">
                                                                <input type="radio" class="sr-only" name="items[{{ $index }}][product_mode]" value="new" x-model="mode">
                                                                {{ __('New product') }}
                                                            </label>
                                                            <label class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                                                   :class="mode === 'existing' ? 'bg-white text-accent-700 shadow-sm dark:bg-slate-700 dark:text-accent-300' : 'text-slate-500 dark:text-slate-400'">
                                                                <input type="radio" class="sr-only" name="items[{{ $index }}][product_mode]" value="existing" x-model="mode">
                                                                {{ __('Link existing') }}
                                                            </label>
                                                        </div>
                                                    </div>

                                                    <div x-show="mode === 'new'" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Brand') }}</label>
                                                            <input type="text" name="items[{{ $index }}][product][brand]" maxlength="255"
                                                                   data-field-label="{{ __('Brand') }}"
                                                                   value="{{ old("items.{$index}.product.brand", '') }}" list="brand-options-{{ $index }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                            <datalist id="brand-options-{{ $index }}">
                                                                @foreach($brandOptions ?? [] as $brandOption)
                                                                    <option value="{{ $brandOption }}"></option>
                                                                @endforeach
                                                            </datalist>
                                                            @error("items.{$index}.product.brand") <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Product Name') }} <span class="text-rose-500">*</span></label>
                                                            <input type="text" name="items[{{ $index }}][product][name]" maxlength="255"
                                                                   data-field-label="{{ __('Product Name') }}"
                                                                   value="{{ old("items.{$index}.product.name", $item->description) }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                            @error("items.{$index}.product.name") <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Model') }}</label>
                                                            <input type="text" name="items[{{ $index }}][product][model]" maxlength="255"
                                                                   data-field-label="{{ __('Model') }}"
                                                                   value="{{ old("items.{$index}.product.model", '') }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Part Number') }}</label>
                                                            <input type="text" name="items[{{ $index }}][product][part_number]" maxlength="120"
                                                                   data-field-label="{{ __('Part Number') }}"
                                                                   value="{{ old("items.{$index}.product.part_number", '') }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('SKU') }}</label>
                                                            <input type="text" name="items[{{ $index }}][product][sku]" maxlength="255"
                                                                   data-field-label="{{ __('SKU') }}"
                                                                   value="{{ old("items.{$index}.product.sku", '') }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                            @error("items.{$index}.product.sku") <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Category') }}</label>
                                                            <x-glide-select :name="'items['.$index.'][product][category]'"
                                                                            :options="$productCategoryOptions"
                                                                            :value="$defaultCategory"
                                                                            :label="__('Category')"
                                                                            size="field" />
                                                        </div>
                                                        <div>
                                                            <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Unit') }}</label>
                                                            <input type="text" name="items[{{ $index }}][product][unit]" maxlength="16"
                                                                   data-field-label="{{ __('Unit') }}"
                                                                   value="{{ old("items.{$index}.product.unit", $item->unit ?: 'pcs') }}"
                                                                   class="h-10 w-full rounded-xl border-slate-300 text-sm text-content-primary focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800">
                                                        </div>
                                                    </div>

                                                    <div x-show="mode === 'existing'" class="mt-4 max-w-xl">
                                                        <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('Catalog product') }} <span class="text-rose-500">*</span></label>
                                                        <x-glide-select :name="'items['.$index.'][product_id]'"
                                                                        :options="$linkableProducts"
                                                                        :value="old('items.'.$index.'.product_id')"
                                                                        :placeholder="__('Search product...')"
                                                                        size="field" searchable :search-placeholder="__('Search product...')" />
                                                        <p class="mt-1 text-xs text-content-tertiary">{{ __('Use this when the product already exists in the pricelist. The price will be added to its history.') }}</p>
                                                        @error("items.{$index}.product_id") <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endunless
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('items') <p class="px-5 pb-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    @foreach($errors->keys() as $errorKey)
                        @if(str_starts_with($errorKey, 'items.'))
                            <p class="px-5 pb-2 text-xs text-rose-600 dark:text-rose-400">{{ $errors->first($errorKey) }}</p>
                        @endif
                    @endforeach
                    <div class="flex flex-col gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-700/60 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Estimated Total Cost') }}</p>
                        <p id="estimator-total-cost" aria-live="polite" class="text-lg font-extrabold tabular-nums text-slate-900 dark:text-slate-100">Rp 0</p>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-700/60">
                        @if($estimatorRequest->status === 'answered')
                            <x-secondary-button type="button" x-on:click="editing = false">{{ __('Cancel') }}</x-secondary-button>
                        @endif
                        <x-icon-button variant="solid" type="submit" icon="upload" label="{{ __('Send Prices') }}" title="{{ __('Send Prices') }}"
                                       x-bind:disabled="sending" x-bind:class="{ 'opacity-60 pointer-events-none': sending }" />
                    </div>
                </form>
            @endif

            <div x-show="!editing" x-cloak class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 uppercase tracking-wider text-slate-500 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3 text-center">{{ __('Item') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Supplier') }}</th>
                            <th class="border-l border-slate-200 px-5 py-3 text-center dark:border-slate-700/70">{{ __('Cost') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Stock') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Warranty') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Valid Until') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($estimatorRequest->items as $item)
                            <tr class="align-top">
                                <td class="min-w-[250px] px-5 py-4 text-left">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $item->description }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $item->product?->sku ?: '-' }} &middot; {{ $item->quantity }} {{ $item->unit }}</p>
                                    @if($item->product_id && (auth()->user()->can('manage-price-requests') || auth()->user()->can('manage-sales-leads') || auth()->user()->can('manage-admin') || auth()->user()->hasRole('ceo')))
                                        <a href="{{ route('estimator.price-history', ['product_id' => $item->product_id]) }}" class="mt-1 inline-block text-[11px] font-semibold text-accent-600 hover:underline dark:text-accent-400">{{ __('Price History') }}</a>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-left text-slate-600 dark:text-slate-300">{{ $item->supplier?->name ?? '-' }}</td>
                                <td class="border-l border-slate-100 px-5 py-4 text-right font-semibold tabular-nums text-slate-800 dark:border-slate-700/60 dark:text-slate-100">
                                    {{ $item->price !== null ? 'Rp '.number_format((float) $item->price, 0, ',', '.') : '-' }}
                                    @if($item->price_includes_tax && $item->price_before_tax !== null)
                                        <p class="mt-0.5 text-[10px] font-normal text-slate-400">
                                            {{ __('Including VAT') }} &middot; {{ __('Net') }} Rp {{ number_format((float) $item->price_before_tax, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($item->stock_status)
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->stock_status === 'indent' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' }}">
                                            {{ $item->stock_status === 'indent' ? __('Indent') : __('Ready') }}
                                        </span>
                                        @if($item->stock_eta)<p class="mt-0.5 text-[11px] text-slate-400">{{ $item->stock_eta }}</p>@endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-left text-slate-600 dark:text-slate-300">{{ $item->warranty_info ?: '-' }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $item->valid_until?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $itemStatusColors[$item->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            @can('decide', $estimatorRequest)
                @if($estimatorRequest->status === 'answered')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-600 dark:bg-slate-800">
                        <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Review Prices') }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Accept the prices or ask Estimator for a revision.') }}</p>
                        <form action="{{ route('estimator.requests.accept', $estimatorRequest) }}" method="POST" class="mt-4"
                              x-data="{ submitting: false }" @submit="submitting = true"
                              data-confirm="{{ __('The prices are locked and used for the customer quotation.') }}"
                              data-confirm-title="{{ __('Accept these prices as final?') }}"
                              data-confirm-tone="success"
                              data-confirm-label="{{ __('Yes, accept prices') }}"
                              data-confirm-details="{{ json_encode([
                                  ['label' => __('Customer'), 'value' => $estimatorRequest->customer?->name ?? '-'],
                                  ['label' => __('Request'), 'value' => '#'.$estimatorRequest->id],
                              ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
                            @csrf
                            <x-icon-button type="submit" icon="sparkles" label="{{ __('Accept Prices') }}" title="{{ __('Accept Prices') }}"
                                           x-bind:disabled="submitting" x-bind:class="{ 'opacity-60 pointer-events-none': submitting }" />
                        </form>
                        <form action="{{ route('estimator.requests.revision', $estimatorRequest) }}" method="POST" class="mt-4 border-t border-slate-200 pt-4 dark:border-slate-600"
                              x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <label for="estimator-revision-reason" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">{{ __('Revision reason') }}</label>
                            <textarea id="estimator-revision-reason" name="reason" rows="3" required maxlength="2000" class="w-full rounded-xl border-slate-300 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800" placeholder="{{ __('Explain what must be revised (price, product, stock, or warranty).') }}">{{ old('reason') }}</textarea>
                            <div class="mt-2">
                                <x-icon-button type="submit" icon="edit" label="{{ __('Request Revision') }}" title="{{ __('Request Revision') }}"
                                               x-bind:disabled="submitting" x-bind:class="{ 'opacity-60 pointer-events-none': submitting }" />
                            </div>
                        </form>
                    </section>
                @endif
            @endcan

            @if($isEstimator && $contactSuppliers->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-600 dark:bg-slate-800">
                    <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Supplier Contacts') }}</h2>
                    <div class="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-700/60">
                        @foreach($contactSuppliers as $supplier)
                            @php
                                $supPhone = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', (string) $supplier->phone));
                                $supContact = $supplier->contact_person ?: $supplier->name;
                                $supWaMsg = "Halo {$supContact}, saya {$estimatorName} dari 3DY. Mau cek stok dan harga modal untuk barang berikut ya:\n{$waItemLines}\nApakah ready stok atau indent? Dan harga ini bisa di-keep sampai kapan ya? Terima kasih.";
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $supplier->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $supplier->contact_person ?: '-' }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($supplier->phone)
                                        <x-icon-button as="a" icon="whatsapp" href="https://wa.me/{{ $supPhone }}?text={{ rawurlencode($supWaMsg) }}" target="_blank" rel="noopener" title="{{ __('WhatsApp') }}" />
                                    @endif
                                    @if($supplier->email)
                                        <x-icon-button as="a" icon="mail" href="mailto:{{ $supplier->email }}" title="{{ __('Email') }}" />
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @can('cancel', $estimatorRequest)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-600 dark:bg-slate-800">
                    <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Cancel Request') }}</h2>
                    <form action="{{ route('estimator.requests.cancel', $estimatorRequest) }}" method="POST" class="mt-3"
                          data-confirm="{{ __('This request will be closed and removed from the estimator queue. You can restore it to its previous status later.') }}"
                          data-confirm-title="{{ __('Cancel this request?') }}"
                          data-confirm-tone="danger"
                          data-confirm-label="{{ __('Yes, cancel request') }}"
                          data-confirm-details="{{ json_encode([
                              ['label' => __('Customer'), 'value' => $estimatorRequest->customer?->name ?? '-'],
                              ['label' => __('Request'), 'value' => '#'.$estimatorRequest->id],
                          ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
                        @csrf
                        <x-icon-button type="submit" icon="delete" label="{{ __('Cancel Request') }}" title="{{ __('Cancel Request') }}" />
                    </form>
                </section>
            @endcan

            @can('restore', $estimatorRequest)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-600 dark:bg-slate-800">
                    <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ __('Restore Request') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('This request returns to the status before it was cancelled.') }}</p>
                    <form action="{{ route('estimator.requests.restore', $estimatorRequest) }}" method="POST" class="mt-3"
                          data-confirm="{{ __('This request will be reopened and return to the status before it was cancelled.') }}"
                          data-confirm-title="{{ __('Restore this request?') }}"
                          data-confirm-tone="success"
                          data-confirm-label="{{ __('Yes, restore request') }}"
                          data-confirm-details="{{ json_encode([
                              ['label' => __('Customer'), 'value' => $estimatorRequest->customer?->name ?? '-'],
                              ['label' => __('Request'), 'value' => '#'.$estimatorRequest->id],
                          ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
                        @csrf
                        <x-icon-button type="submit" icon="reset" label="{{ __('Restore Request') }}" title="{{ __('Restore Request') }}" />
                    </form>
                </section>
            @endcan
        </div>
    </div>

    @once
        <script>
            function recalcEstimatorTotal() {
                if (typeof window.parseRupiah !== 'function') return;
                const totalEl = document.getElementById('estimator-total-cost');
                if (!totalEl) return;
                const vatRate = {{ (float) \App\Models\AppSetting::vatRate() }};

                let total = 0;
                document.querySelectorAll('[data-estimator-row]').forEach((row) => {
                    const qty = parseFloat(row.dataset.qty || '0') || 0;
                    const priceInput = row.querySelector('input[name$="[price]"]');
                    let unit = window.parseRupiah(priceInput?.value);
                    const includesTax = row.querySelector('input[name$="[price_includes_tax]"]')?.checked;
                    if (includesTax && vatRate > 0) {
                        unit = unit / (1 + (vatRate / 100));
                    }
                    total += qty * unit;
                });

                totalEl.textContent = 'Rp ' + (total ? total.toLocaleString('id-ID') : '0');
            }

            function toggleStockEta(select) {
                const row = select.closest('[data-estimator-row]');
                if (!row) return;

                const wrapper = row.querySelector('[data-stock-eta]');
                const input = wrapper?.querySelector('input[name$="[stock_eta]"]');
                if (!wrapper || !input) return;

                const isIndent = select.value === 'indent';
                wrapper.classList.toggle('hidden', !isIndent);
                input.disabled = !isIndent;
                if (!isIndent) input.value = '';
            }

            function fillRowField(index, field, value) {
                const el = document.querySelector(`[name="items[${index}][${field}]"]`);
                if (!el) return false;
                el.value = value ?? '';
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
                return true;
            }

            function remountGlide(mount, value) {
                if (!mount || typeof window.__glideRemount !== 'function') return false;
                let options = [];
                try {
                    options = JSON.parse(mount.dataset.options || '[]');
                } catch (error) {
                    return false;
                }
                return window.__glideRemount(mount, options, String(value ?? ''));
            }

            function toggleStockEtaFromEvent(event) {
                const row = event.target.closest('[data-estimator-row]');
                const hidden = row?.querySelector('[name$="[stock_status]"]');
                if (hidden) toggleStockEta(hidden);
            }

            function useLastPrice(index, log) {
                const priceInput = document.querySelector(`[name="items[${index}][price]"]`);
                const row = priceInput?.closest('[data-estimator-row]');
                setRupiahValue(priceInput, log.price);

                if (row && log.supplier_id) {
                    remountGlide(row.querySelector('[data-glide-field="supplier"] [data-glide-mount]'), log.supplier_id);
                }

                if (row) {
                    const stockMount = row.querySelector('[data-glide-field="stock"] [data-glide-mount]');
                    if (stockMount) {
                        remountGlide(stockMount, log.stock_status || 'ready');
                        const stockHidden = row.querySelector('[name$="[stock_status]"]');
                        if (stockHidden) toggleStockEta(stockHidden);
                    }
                }

                fillRowField(index, 'stock_eta', log.stock_eta || '');
                fillRowField(index, 'warranty_info', log.warranty_info || '');
                fillRowField(index, 'valid_until', log.valid_until || '');
                const taxBox = row?.querySelector('[name$="[price_includes_tax]"]');
                if (taxBox) taxBox.checked = !!log.price_includes_tax;
                recalcEstimatorTotal();

                if (row && row.animate) {
                    row.animate(
                        [
                            { backgroundColor: 'rgba(16, 185, 129, 0.14)' },
                            { backgroundColor: 'transparent' },
                        ],
                        { duration: 800, easing: 'ease-out' },
                    );
                }
            }

            function copyFirstValidUntilToAll() {
                const first = document.querySelector('[data-estimator-row] input[name$="[valid_until]"]');
                if (!first || !first.value) return;

                document.querySelectorAll('[data-estimator-row] input[name$="[valid_until]"]').forEach((input) => {
                    input.value = first.value;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }

            function setKeepDate(index, dateStr) {
                fillRowField(index, 'valid_until', dateStr);
            }

            document.addEventListener('DOMContentLoaded', recalcEstimatorTotal);
            document.addEventListener('change', function (event) {
                if (event.target.matches('input[name$="[price_includes_tax]"]')) {
                    recalcEstimatorTotal();
                }
            });
            recalcEstimatorTotal();
        </script>
    @endonce
</x-app-layout>
