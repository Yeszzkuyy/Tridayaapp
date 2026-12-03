<x-app-layout>
    @php
        $companyOptions = collect(\App\Models\Lead::PT_GROUPS)
            ->map(fn ($pt) => ['value' => $pt, 'label' => $pt])
            ->all();
        $statusOptions = collect(\App\Models\Proposal::STATUSES)
            ->map(fn ($status) => ['value' => $status, 'label' => \App\Models\Proposal::statusLabel($status)])
            ->all();
        $ownerOptions = $salesOwners
            ->map(fn ($owner) => ['value' => (string) $owner->id, 'label' => $owner->name])
            ->all();
    @endphp

    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Quotation Recap') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Quotation report by period, company, status, and sales owner.') }}</p>
        </div>
        <x-back-button :href="route('inside-sales.quotations.index')" :label="__('Back')" />
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        @foreach([
            ['label' => __('Total'), 'value' => $summary['total'], 'style' => 'text-slate-800 dark:text-slate-100', 'note' => 'Rp '.number_format($summary['value'], 0, ',', '.')],
            ['label' => __('Draft'), 'value' => $summary['draft'], 'style' => 'text-slate-700 dark:text-slate-200', 'note' => null],
            ['label' => __('Ready'), 'value' => $summary['ready'], 'style' => 'text-blue-700 dark:text-blue-300', 'note' => null],
            ['label' => __('Sent'), 'value' => $summary['sent'], 'style' => 'text-indigo-700 dark:text-indigo-300', 'note' => null],
            ['label' => __('Won / PO'), 'value' => $summary['won'], 'style' => 'text-emerald-700 dark:text-emerald-300', 'note' => null],
            ['label' => __('Lost'), 'value' => $summary['lost'], 'style' => 'text-red-600 dark:text-red-400', 'note' => null],
        ] as $card)
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $card['style'] }}">{{ number_format($card['value']) }}</p>
                @if($card['note'])
                    <p class="mt-1 text-xs font-medium text-slate-400">{{ $card['note'] }}</p>
                @endif
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('inside-sales.quotations.recap') }}" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label for="date-from" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('From') }}</label>
            <input id="date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                   class="h-10 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <div>
            <label for="date-to" class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('To') }}</label>
            <input id="date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                   class="h-10 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <x-glide-select name="company_code" size="field" :options="$companyOptions" :value="$filters['company_code'] ?? ''"
                        :label="__('Company')" :empty-label="__('All Companies')" class="w-40" />
        <x-glide-select name="status" size="field" :options="$statusOptions" :value="$filters['status'] ?? ''"
                        :label="__('Status')" :empty-label="__('All Statuses')" class="w-48" />
        <x-glide-select name="sales_owner" size="field" :options="$ownerOptions" :value="$filters['sales_owner'] ?? ''"
                        :label="__('Sales Owner')" :empty-label="__('All Sales')" class="w-52" />
        <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
        @if(request()->hasAny(['date_from', 'date_to', 'company_code', 'status', 'sales_owner']))
            <x-icon-button as="a" icon="reset" href="{{ route('inside-sales.quotations.recap') }}" title="{{ __('Reset') }}" />
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        @if($proposals->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No quotations found.') }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Adjust the period or filters to see other quotations.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-5 py-3">{{ __('Quotation') }}</th>
                            <th class="px-5 py-3">{{ __('Customer') }}</th>
                            <th class="px-5 py-3">{{ __('Company') }}</th>
                            <th class="px-5 py-3">{{ __('Sales Owner') }}</th>
                            <th class="px-5 py-3">{{ __('Date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($proposals as $proposal)
                            @php
                                $canOpen = (int) $proposal->created_by === (int) auth()->id()
                                    || (int) ($proposal->lead?->assigned_to ?? 0) === (int) auth()->id()
                                    || (int) ($proposal->leadTask?->assigned_to ?? 0) === (int) auth()->id();
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($canOpen)
                                            <a href="{{ route('inside-sales.quotations.show', $proposal) }}" class="font-semibold text-accent-600 hover:underline dark:text-accent-400">{{ $proposal->proposal_number }}</a>
                                        @else
                                            <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $proposal->proposal_number }}</span>
                                        @endif
                                        @if((int) $proposal->revision_number > 0)
                                            <span class="inline-flex rounded-full bg-accent-500/10 px-2 py-0.5 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">{{ $proposal->revisionLabel() }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $proposal->customer }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $proposal->company_code ?: $proposal->letterhead_pt ?: '-' }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $proposal->lead?->assignee?->name ?? $proposal->creator?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $proposal->proposal_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-right font-medium tabular-nums text-slate-700 dark:text-slate-200">Rp {{ number_format((float) $proposal->grand_total, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\Proposal::statusBadgeClasses($proposal->status) }}">
                                        {{ \App\Models\Proposal::statusLabel($proposal->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($canOpen)
                                            <x-icon-button as="a" icon="view" href="{{ route('inside-sales.quotations.show', $proposal) }}" title="{{ __('View details') }}" />
                                            <x-icon-button as="a" icon="download" href="{{ route('sales.proposals.pdf', $proposal) }}" title="{{ __('Download PDF') }}" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-700/60">{{ $proposals->links() }}</div>
        @endif
    </div>
</x-app-layout>
