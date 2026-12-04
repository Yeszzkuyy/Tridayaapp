<x-app-layout>
    @php
        $ptOptions = collect(\App\Models\Lead::PT_GROUPS)->map(fn ($pt) => ['value' => $pt, 'label' => $pt])->all();
        $statusOptions = $statuses->map(fn ($status) => ['value' => (string) $status->id, 'label' => $status->name])->all();
    @endphp

    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Project Documents') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Administrative document completeness per project.') }}</p>
        </div>
        <x-back-button :href="route('inside-sales.dashboard')" :label="__('Back')" />
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([
            ['label' => __('Projects'), 'value' => $summary['projects'], 'style' => 'text-slate-800 dark:text-slate-100'],
            ['label' => __('PO Received'), 'value' => $summary['po'], 'style' => 'text-emerald-700 dark:text-emerald-300'],
            ['label' => __('BAST Signed'), 'value' => $summary['bast'], 'style' => 'text-cyan-700 dark:text-cyan-300'],
            ['label' => __('Documents'), 'value' => $summary['documents'], 'style' => 'text-violet-700 dark:text-violet-300'],
        ] as $card)
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $card['style'] }}">{{ number_format($card['value']) }}</p>
            </div>
        @endforeach
    </div>

    @if(($retailQuotations ?? collect())->isNotEmpty())
        <div class="mb-5 overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm dark:border-amber-800/60 dark:bg-slate-800/90">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 px-5 py-3 dark:border-amber-800/40">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Retail Order Tracking') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Client PO → Stock → Delivery Receipt → Finish. Installation checklist only when included.') }}</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-amber-50/60 text-left text-xs font-semibold uppercase tracking-wider text-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                        <tr>
                            <th class="px-4 py-2">{{ __('Quotation') }}</th>
                            <th class="px-4 py-2">{{ __('Client PO No.') }}</th>
                            <th class="px-4 py-2">{{ __('Stock Status') }}</th>
                            <th class="px-4 py-2">{{ __('Delivery Receipt / Resi') }}</th>
                            <th class="px-4 py-2 text-center">{{ __('Installation') }}</th>
                            <th class="px-4 py-2 text-center">{{ __('Finish') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Save') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($retailQuotations as $retail)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $retail->proposal_number }}</p>
                                    <p class="text-xs text-slate-400">{{ $retail->customer }} · Rp {{ number_format($retail->grand_total, 0, ',', '.') }}</p>
                                </td>
                                <td class="px-4 py-3" colspan="4">
                                    <form id="retail-track-{{ $retail->id }}" action="{{ route('inside-sales.projects.retail-tracking.update', $retail) }}" method="POST" class="grid grid-cols-1 gap-2 sm:grid-cols-4">
                                        @csrf
                                        <input type="text" name="client_po_number" value="{{ $retail->client_po_number }}" placeholder="{{ __('PO number') }}"
                                               class="h-9 w-full rounded-xl border border-slate-300 px-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                                        <select name="stock_status" class="h-9 w-full rounded-xl border border-slate-300 px-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                                            <option value="">{{ __('Select') }}</option>
                                            <option value="ready" @selected($retail->stock_status === 'ready')>{{ __('Ready') }}</option>
                                            <option value="indent" @selected($retail->stock_status === 'indent')>{{ __('Indent') }}</option>
                                        </select>
                                        <input type="text" name="delivery_receipt_number" value="{{ $retail->delivery_receipt_number }}" placeholder="{{ __('Receipt / resi') }}"
                                               class="h-9 w-full rounded-xl border border-slate-300 px-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                                        <input type="hidden" name="retail_completed" value="0">
                                        <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                            <input type="checkbox" name="retail_completed" value="1" @checked($retail->retail_completed_at) class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            {{ __('Finish') }}
                                        </label>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($retail->hasInstallation())
                                        <span class="inline-flex rounded-full bg-violet-100 px-2 py-0.5 text-xs font-semibold text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">{{ __('Required') }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($retail->retail_completed_at)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ __('Done') }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('Open') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-icon-button icon="check-circle" type="submit" form="retail-track-{{ $retail->id }}" title="{{ __('Save tracking') }}" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('inside-sales.projects.documents') }}" class="mb-4 flex flex-wrap items-end gap-2">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search project or customer...') }}"
               class="h-10 w-64 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
        <x-glide-select name="pt_group" size="field" :options="$ptOptions" :value="request('pt_group')"
                        :label="__('Company')" :empty-label="__('All Companies')" class="w-40" />
        <x-glide-select name="status" size="field" :options="$statusOptions" :value="request('status')"
                        :label="__('Project Status')" :empty-label="__('All Statuses')" class="w-48" />
        <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
        @if(request()->hasAny(['search', 'pt_group', 'status']))
            <x-icon-button as="a" icon="reset" href="{{ route('inside-sales.projects.documents') }}" title="{{ __('Reset') }}" />
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        @if($projects->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No projects found.') }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Projects will appear here after a quotation is converted.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-5 py-3">{{ __('Project') }}</th>
                            <th class="px-5 py-3">{{ __('Customer') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('PO') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('SPK') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('BAST') }}</th>
                            <th class="px-5 py-3 text-center">{{ __('Contract') }}</th>
                            <th class="px-5 py-3">{{ __('Completeness') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($projects as $project)
                            @php
                                $checks = $project->document_checks;
                                $score = (int) $project->document_score;
                                $percent = (int) round(($score / 4) * 100);
                                $barColor = $percent === 100 ? 'bg-emerald-500' : ($percent >= 50 ? 'bg-amber-500' : 'bg-rose-500');
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $project->project_name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $project->project_code ?: $project->quotation_number ?: '#' . $project->id }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-600 dark:text-slate-300">{{ $project->customer?->name ?? '-' }}</p>
                                    @if($project->customer?->pt_group)
                                        <span class="mt-0.5 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300">{{ $project->customer->pt_group }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $project->status?->name ?? '-' }}</td>
                                @foreach(['po', 'spk', 'bast', 'kontrak'] as $key)
                                    <td class="px-5 py-3 text-center">
                                        @if($checks[$key])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                <x-icon name="check-circle" class="h-3 w-3" />
                                                {{ __('Ready') }}
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500 dark:bg-slate-700 dark:text-slate-400">
                                                {{ __('Missing') }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300">{{ $score }}/4</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($project->customer && \App\Support\CustomerAccess::canView(auth()->user(), $project->customer))
                                            <x-icon-button as="a" icon="customer" href="{{ route('inside-sales.customers.show', $project->customer) }}" title="{{ __('View customer') }}" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-700/60">{{ $projects->links() }}</div>
        @endif
    </div>
</x-app-layout>
