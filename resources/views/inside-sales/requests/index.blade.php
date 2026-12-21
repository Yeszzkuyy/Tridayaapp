<x-app-layout>
    @php
        $source = $source ?? 'all';
        $jenis = $jenis ?? 'all';
        $user = auth()->user();
        $canGenerateQuotation = $user && (
            $user->hasRole('super-admin')
            || $user->can('manage-inside-sales')
        );
        $sourcePills = [
            ['value' => 'all', 'label' => __('Semua'), 'count' => $counts['all']],
            ['value' => 'marketing', 'label' => __('Follow Up Inside Sales'), 'count' => $counts['marketing']],
            ['value' => 'sales', 'label' => __('Request Sales'), 'count' => $counts['sales']],
        ];
        $typePills = [
            ['value' => 'all', 'label' => __('All types'), 'count' => $counts['all']],
            ['value' => 'quotation', 'label' => __('Quotation'), 'count' => $counts['quotation']],
            ['value' => 'document', 'label' => __('Dokumen'), 'count' => $counts['document']],
        ];
        $statusOptions = collect(\App\Models\LeadTask::STATUSES)
            ->map(fn ($status) => ['value' => $status, 'label' => \App\Models\LeadTask::statusLabel($status)])
            ->all();
        $statusClass = [
            'todo' => 'bg-slate-100 text-slate-700 dark:bg-slate-700/60 dark:text-slate-200',
            'waiting_inside_sales' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
            'in_progress' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            'quotation_ready' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            'review' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
            'done' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Request Queue') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Quotation and document requests assigned to you.') }}</p>
        </div>
        <x-back-button :href="route('inside-sales.dashboard')" :label="__('Back')" />
    </div>

    <div class="relative" data-inside-requests-root>
        @include('inside-sales.partials.page-skeleton')

        <div data-inside-requests-content>
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach([
            ['label' => __('Menunggu Inside Sales'), 'value' => $counts['waiting_inside_sales'], 'status' => 'waiting_inside_sales', 'style' => 'text-blue-700 dark:text-blue-300'],
            ['label' => __('In Progress'), 'value' => $counts['in_progress'], 'status' => 'in_progress', 'style' => 'text-amber-700 dark:text-amber-300'],
            ['label' => __('Quotation Siap'), 'value' => $counts['quotation_ready'], 'status' => 'quotation_ready', 'style' => 'text-emerald-700 dark:text-emerald-300'],
            ['label' => __('Done'), 'value' => $counts['done'], 'status' => 'done', 'style' => 'text-emerald-700 dark:text-emerald-300'],
            ['label' => __('Cancelled'), 'value' => $counts['cancelled'], 'status' => 'cancelled', 'style' => 'text-red-700 dark:text-red-300'],
        ] as $card)
            <a href="{{ route('inside-sales.requests.index', ['status' => $card['status']]) }}"
               class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800/60 dark:bg-slate-800/90">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $card['style'] }}">{{ number_format($card['value']) }}</p>
            </a>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach($sourcePills as $pill)
            @php
                $isActive = $source === $pill['value'];
                $pillQuery = array_merge(request()->except(['page', 'source']), ['source' => $pill['value']]);
            @endphp
            <a href="{{ route('inside-sales.requests.index', $pillQuery) }}"
               class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold transition-all duration-200 active:scale-95 {{ $isActive
                    ? 'border-accent-600 bg-accent-600 text-white shadow-sm shadow-accent-500/30'
                    : 'border-slate-200 bg-[var(--card-bg)] text-slate-600 hover:border-accent-300 hover:text-accent-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-accent-500/60 dark:hover:text-accent-300' }}">
                {{ $pill['label'] }}
                <span class="rounded-full px-2 py-0.5 text-xs tabular-nums {{ $isActive
                    ? 'bg-white/20 text-white'
                    : 'bg-[var(--input-bg)] text-slate-500 dark:text-slate-400' }}">{{ number_format($pill['count']) }}</span>
            </a>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach($typePills as $pill)
            @php
                $isActive = $jenis === $pill['value'];
                $pillQuery = array_merge(request()->except(['page', 'jenis']), ['jenis' => $pill['value']]);
            @endphp
            <a href="{{ route('inside-sales.requests.index', $pillQuery) }}"
               class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all duration-200 active:scale-95 {{ $isActive
                    ? 'border-slate-800 bg-slate-800 text-white dark:border-slate-200 dark:bg-slate-200 dark:text-slate-900'
                    : 'border-slate-200 bg-[var(--card-bg)] text-slate-600 hover:border-slate-400 hover:text-slate-800 dark:border-slate-700 dark:text-slate-300 dark:hover:border-slate-500 dark:hover:text-slate-100' }}">
                {{ $pill['label'] }}
                <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums {{ $isActive
                    ? 'bg-white/20 text-white dark:bg-slate-900/15 dark:text-slate-900'
                    : 'bg-[var(--input-bg)] text-slate-500 dark:text-slate-400' }}">{{ number_format($pill['count']) }}</span>
            </a>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('inside-sales.requests.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search request or customer...') }}"
                   class="h-10 w-64 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
            <x-glide-select name="status" size="field" :options="$statusOptions" :value="request('status')"
                            :label="__('Status')" :empty-label="__('All Statuses')" autosubmit class="w-44" />
            <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
            @if(request()->filled('search') || request()->filled('status'))
                <x-icon-button as="a" icon="reset" href="{{ route('inside-sales.requests.index') }}" title="{{ __('Reset') }}" />
            @endif
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
        @if($tasks->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No requests found.') }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Requests from Sales will appear here.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-5 py-3">{{ __('Request') }}</th>
                            <th class="px-5 py-3">{{ __('Customer') }}</th>
                            <th class="px-5 py-3">{{ __('Request From') }}</th>
                            <th class="px-5 py-3">{{ __('PIC / Sales Owner') }}</th>
                            <th class="px-5 py-3">{{ __('Due') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                            <th class="px-5 py-3">{{ __('Result') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($tasks as $task)
                            <tr class="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                <td class="px-5 py-3">
                                    <p class="max-w-[260px] truncate font-medium text-slate-800 dark:text-slate-100">{{ $task->title }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $task->isDocumentRequest() ? 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' : 'bg-accent-500/10 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300' }}">
                                            {{ $task->requestTypeBadge() }}
                                        </span>
                                        <span class="text-xs text-slate-400">{{ $task->items_count }} {{ __('item(s)') }} · {{ $task->attachments_count }} {{ __('file(s)') }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $task->lead?->customer?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $task->senderLabel() }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">
                                    <p>{{ $task->salesOwner()?->name ?? '-' }}</p>
                                    @if($task->assignee && (int) $task->assignee->id !== (int) ($task->salesOwner()?->id ?? 0))
                                        <p class="mt-0.5 text-xs text-slate-400">{{ __('PIC') }}: {{ $task->assignee->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass[$task->status] ?? $statusClass['todo'] }}">
                                        {{ \App\Models\LeadTask::statusLabel($task->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    @if($task->proposal)
                                        <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $task->proposal->proposal_number }}</span>
                                    @elseif($task->isDocumentRequest())
                                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            {{ $task->attachments_count > 0 ? __('Document ready') : __('Waiting for document') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($task->proposal)
                                            <x-task-complete-button :task="$task" />
                                        @elseif($canGenerateQuotation && ! $task->isDocumentRequest())
                                            <x-icon-button as="a" icon="sparkles" label="{{ __('Buat Quotation') }}"
                                                           href="{{ route('inside-sales.quotations.create', $task) }}"
                                                           title="{{ __('Buat Quotation') }}" />
                                        @endif
                                        <x-icon-button as="a" icon="view" label="{{ __('Open Task') }}" href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Open Task') }}" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 dark:border-slate-700/60">{{ $tasks->links() }}</div>
        @endif
    </div>
        </div>
    </div>

    <script>
        (function () {
            var root = document.querySelector('[data-inside-requests-root]');
            if (!root) return;
            var skeleton = root.querySelector('[data-page-skeleton]');
            if (!skeleton) return;

            var hide = function () {
                skeleton.classList.add('hidden');
            };
            var show = function () {
                skeleton.classList.remove('hidden');
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    requestAnimationFrame(hide);
                }, { once: true });
            } else {
                requestAnimationFrame(hide);
            }

            window.addEventListener('pageshow', hide);

            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (form && form.tagName === 'FORM' && (form.getAttribute('method') || 'get').toLowerCase() === 'get') {
                    show();
                }
            }, true);

            root.addEventListener('click', function (event) {
                var link = event.target.closest ? event.target.closest('a[href]') : null;
                if (!link || link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                var href = link.getAttribute('href') || '';
                if (href === '' || href.charAt(0) === '#') return;
                show();
            }, true);
        })();
    </script>
</x-app-layout>
