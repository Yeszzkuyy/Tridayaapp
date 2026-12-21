<x-app-layout>
    @include('partials.lynk-dashboard-motion')

    {{-- Open header: judul menyatu dengan background, tanggal + aksi di kanan. --}}
    <div class="mb-6 flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
            {{ __('Inside Sales') }}
        </h1>
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-sm dark:border-slate-800/70 dark:bg-slate-800/90 dark:text-slate-300">
                <x-icon name="calendar" class="h-3.5 w-3.5 text-accent-600 dark:text-accent-400" />
                <span>{{ now()->locale(app()->getLocale())->translatedFormat('l, d F Y') }}</span>
            </div>
            <x-icon-button as="a" icon="leads" href="{{ route('inside-sales.requests.index') }}" title="{{ __('Request Queue') }}" />
            <x-icon-button as="a" icon="clipboard-check" href="{{ route('inside-sales.todos.index') }}" title="{{ __('To Do List') }}" />
        </div>
    </div>

    {{-- Ringkasan antrean & status quotation --}}
    @php
        $cards = [
            [
                'label' => __('Incoming Queue'),
                'value' => (int) $kpi['open'],
                'icon' => 'message',
                'ambient' => 'bg-blue-500/15 dark:bg-blue-500/20',
                'iconBg' => 'bg-blue-500/10 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300',
                'color' => '#3b82f6',
                'gradId' => 'inside-spark-queue',
                'spark' => \App\Support\SparklineBuilder::fromSeries($spark['open'], (int) $kpi['open']),
            ],
            [
                'label' => __('Draft Quotation'),
                'value' => (int) $kpi['draft'],
                'icon' => 'file-text',
                'ambient' => 'bg-slate-500/15 dark:bg-slate-500/20',
                'iconBg' => 'bg-slate-500/10 text-slate-600 dark:bg-slate-500/15 dark:text-slate-300',
                'color' => '#64748b',
                'gradId' => 'inside-spark-draft',
                'spark' => \App\Support\SparklineBuilder::fromSeries($spark['draft'], (int) $kpi['draft']),
            ],
            [
                'label' => __('Ready to Send'),
                'value' => (int) $kpi['ready'],
                'icon' => 'clipboard-check',
                'ambient' => 'bg-cyan-500/15 dark:bg-cyan-500/20',
                'iconBg' => 'bg-cyan-500/10 text-cyan-600 dark:bg-cyan-500/15 dark:text-cyan-300',
                'color' => '#06b6d4',
                'gradId' => 'inside-spark-ready',
                'spark' => \App\Support\SparklineBuilder::fromSeries($spark['ready'], (int) $kpi['ready']),
            ],
            [
                'label' => __('Sent'),
                'value' => (int) $kpi['sent'],
                'icon' => 'mail',
                'ambient' => 'bg-indigo-500/15 dark:bg-indigo-500/20',
                'iconBg' => 'bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
                'color' => '#6366f1',
                'gradId' => 'inside-spark-sent',
                'spark' => \App\Support\SparklineBuilder::fromSeries($spark['sent'], (int) $kpi['sent']),
            ],
            [
                'label' => __('Won / PO'),
                'value' => (int) $kpi['won'],
                'icon' => 'check-circle',
                'ambient' => 'bg-emerald-500/15 dark:bg-emerald-500/20',
                'iconBg' => 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                'color' => '#10b981',
                'gradId' => 'inside-spark-won',
                'spark' => \App\Support\SparklineBuilder::fromSeries($spark['won'], (int) $kpi['won']),
            ],
        ];
    @endphp

    <div class="relative" data-inside-dashboard-root>
        @include('inside-sales.partials.page-skeleton')

        <div data-inside-dashboard-content>
    <div class="mb-4 grid w-full grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-5">
        @foreach($cards as $idx => $card)
            @php $delay = 100 + ($idx * 80); @endphp
            <div style="--d: {{ $delay }}ms"
                 class="lynk-enter lynk-kpi-card group relative flex min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-slate-100 bg-white p-4 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-slate-800/60 dark:bg-slate-800/90">
                <span aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full blur-2xl transition-opacity duration-500 group-hover:opacity-100 {{ $card['ambient'] }}"></span>
                <div class="relative z-10 flex items-center gap-3.5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition-transform duration-300 group-hover:scale-105 {{ $card['iconBg'] }}">
                        <x-icon name="{{ $card['icon'] }}" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-0.5 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white"
                           data-countup="{{ $card['value'] }}" data-countup-delay="{{ $delay + 20 }}">{{ number_format($card['value']) }}</p>
                    </div>
                </div>
                <div class="relative z-10 -mx-4 -mb-4 mt-3 pt-1">
                    <svg viewBox="0 0 240 52" class="h-11 w-full overflow-visible" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="{{ $card['gradId'] }}" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="{{ $card['color'] }}" stop-opacity="{{ $card['spark']['is_flat'] ? '0.10' : '0.32' }}" />
                                <stop offset="100%" stop-color="{{ $card['color'] }}" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>
                        <path class="lynk-spark-area" d="{{ $card['spark']['area'] }}" fill="url(#{{ $card['gradId'] }})" />
                        <path class="lynk-spark-line" pathLength="100" d="{{ $card['spark']['line'] }}" fill="none" stroke="{{ $card['color'] }}" stroke-width="2.2" stroke-linecap="round" />
                    </svg>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid w-full min-w-0 grid-cols-1 gap-4">
        {{-- Pengingat tugas harian --}}
        <div class="w-full min-w-0 rounded-2xl border border-slate-100 bg-white px-4 py-4 shadow-sm sm:px-5 dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-center">
                <div class="flex shrink-0 flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Daily Reminders') }}</h2>
                    <span class="text-xs text-slate-400">{{ __(':count pending task(s)', ['count' => $todoCounts['pending']]) }}</span>
                </div>
                <form action="{{ route('inside-sales.todos.store') }}" method="POST" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                    @csrf
                    <input type="text" name="title" required maxlength="255" placeholder="{{ __('Add a daily task...') }}"
                           class="h-10 min-w-0 flex-1 rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                    <input type="date" name="due_date" value="{{ today()->toDateString() }}"
                           class="h-10 w-full rounded-xl border border-slate-300 px-3 text-sm focus:border-accent-500 focus:ring-accent-500 sm:w-44 dark:border-slate-600 dark:bg-slate-900/40 dark:text-slate-100">
                    <div class="shrink-0">
                        <x-icon-button type="submit" icon="add" title="{{ __('Add task') }}" />
                    </div>
                </form>
                <div class="shrink-0">
                    <x-icon-button as="a" icon="view" href="{{ route('inside-sales.todos.index') }}" title="{{ __('Open To Do List') }}" />
                </div>
            </div>

            @if(! $todos->isEmpty())
                <ul class="mt-3 grid grid-cols-1 gap-1 border-t border-slate-100 pt-3 sm:grid-cols-2 dark:border-slate-700/60">
                    @foreach($todos as $todo)
                        <li class="flex items-start gap-3 rounded-xl p-2.5 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                            <form action="{{ route('inside-sales.todos.toggle', $todo) }}" method="POST" class="pt-0.5">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="flex h-5 w-5 items-center justify-center rounded-md border border-slate-300 text-transparent transition-colors hover:border-emerald-500 hover:text-emerald-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/50 dark:border-slate-600" title="{{ __('Mark as done') }}" aria-label="{{ __('Mark as done') }}">
                                    <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                </button>
                            </form>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ $todo->title }}</p>
                                <p class="mt-0.5 text-xs {{ $todo->isOverdue() ? 'font-semibold text-red-500' : ($todo->isDueToday() ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-slate-400') }}">
                                    @if($todo->isOverdue())
                                        {{ __('Overdue') }} · {{ $todo->due_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                    @elseif($todo->isDueToday())
                                        {{ __('Today') }}
                                    @elseif($todo->due_date)
                                        {{ $todo->due_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                    @else
                                        {{ __('No due date') }}
                                    @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Antrean request --}}
        <div class="w-full min-w-0 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-700/60 sm:px-5 sm:py-4">
                <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Request Queue') }}</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-slate-400">{{ $kpi['open'] }} {{ __('open') }}</span>
                    <x-icon-button as="a" icon="view" label="{{ __('View All Requests') }} →" href="{{ route('inside-sales.requests.index') }}" title="{{ __('View all requests') }}" />
                </div>
            </div>

            @if($tasks->isEmpty())
                <div class="px-4 py-10 text-center sm:px-5">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('No requests yet.') }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('New requests from Sales will appear here.') }}</p>
                </div>
            @else
                <div class="max-h-[360px] w-full overflow-y-auto overflow-x-hidden">
                    {{-- Layar kecil & sedang: kartu ringkas bertumpuk --}}
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60 lg:hidden">
                        @foreach($tasks as $task)
                            @php
                                $statusClass = match ($task->status) {
                                    'in_progress' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                    'review' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                    'done' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                };
                            @endphp
                            <div class="space-y-2 px-4 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="break-words font-medium text-slate-800 dark:text-slate-100">{{ $task->title }}</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $task->items_count }} {{ __('item(s)') }}</p>
                                    </div>
                                    <span class="inline-flex max-w-full rounded-full px-2.5 py-0.5 text-left text-xs font-semibold {{ $statusClass }}">
                                        {{ \App\Models\LeadTask::statusLabel($task->status) }}
                                    </span>
                                </div>
                                <p class="text-xs font-medium {{ $task->proposal ? 'text-emerald-600 dark:text-emerald-400' : ($task->items_count > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400') }}">
                                    @if($task->proposal)
                                        {{ __('Quotation created.') }}
                                    @elseif($task->items_count > 0)
                                        {{ __('Items ready. Create the quotation.') }}
                                    @else
                                        {{ __('No items yet. Open the task to start.') }}
                                    @endif
                                </p>
                                <div class="grid grid-cols-1 gap-1 text-xs sm:grid-cols-2">
                                    <p class="min-w-0 break-words text-slate-600 dark:text-slate-300">
                                        <span class="text-slate-400">{{ __('Customer') }}:</span>
                                        {{ $task->lead?->customer?->name ?? '-' }}
                                    </p>
                                    <p class="min-w-0 break-words text-slate-600 dark:text-slate-300">
                                        <span class="text-slate-400">{{ __('Sales') }}:</span>
                                        {{ $task->salesColumnUser()?->name ?? '-' }} · {{ $task->salesColumnSubtitle() }}
                                    </p>
                                    <p class="text-slate-600 dark:text-slate-300">
                                        <span class="text-slate-400">{{ __('Due') }}:</span>
                                        {{ $task->due_date?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '-' }}
                                    </p>
                                    <p class="min-w-0 break-words text-slate-600 dark:text-slate-300">
                                        <span class="text-slate-400">{{ __('Quotation') }}:</span>
                                        @if($task->proposal)
                                            @if($task->proposal->pdf_path)
                                                <a href="{{ route('inside-sales.quotations.pdf', $task) }}" class="font-semibold text-accent-600 hover:underline dark:text-accent-400">
                                                    {{ $task->proposal->proposal_number }}
                                                </a>
                                            @else
                                                <span class="font-semibold">{{ $task->proposal->proposal_number }}</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                    @if($task->proposal)
                                        <x-task-complete-button :task="$task" />
                                        <x-icon-button as="a" icon="view" href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Open Task') }}" />
                                    @elseif($task->items_count > 0)
                                        <x-icon-button as="a" variant="solid" icon="file-text"
                                                       href="{{ route('inside-sales.quotations.create', $task) }}" title="{{ __('Create Quotation') }}" />
                                        <x-icon-button as="a" icon="view" href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Open Task') }}" />
                                    @else
                                        <x-icon-button as="a" variant="solid" icon="edit"
                                                       href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Work on Task') }}" />
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Layar desktop: tabel penuh tanpa scroll horizontal --}}
                    <div class="hidden w-full lg:block">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-900/40">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Request') }}</th>
                                    <th class="px-4 py-3">{{ __('Customer') }}</th>
                                    <th class="px-4 py-3">{{ __('Sales') }}</th>
                                    <th class="px-4 py-3">{{ __('Due') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Quotation') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                @foreach($tasks as $task)
                                    @php
                                        $statusClass = match ($task->status) {
                                            'in_progress' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                            'review' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                            'done' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                            'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                                            default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                        };
                                    @endphp
                                    <tr class="transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35">
                                        <td class="px-4 py-3 align-top">
                                            <p class="break-words font-medium text-slate-800 dark:text-slate-100">{{ $task->title }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $task->items_count }} {{ __('item(s)') }}</p>
                                            <p class="mt-1 text-xs font-medium {{ $task->proposal ? 'text-emerald-600 dark:text-emerald-400' : ($task->items_count > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400') }}">
                                                @if($task->proposal)
                                                    {{ __('Quotation created.') }}
                                                @elseif($task->items_count > 0)
                                                    {{ __('Items ready. Create the quotation.') }}
                                                @else
                                                    {{ __('No items yet. Open the task to start.') }}
                                                @endif
                                            </p>
                                        </td>
                                        <td class="break-words px-4 py-3 align-top text-slate-600 dark:text-slate-300">{{ $task->lead?->customer?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 align-top text-slate-600 dark:text-slate-300">
                                            <p>{{ $task->salesColumnUser()?->name ?? '-' }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $task->salesColumnSubtitle() }}</p>
                                        </td>
                                        <td class="px-4 py-3 align-top text-slate-600 dark:text-slate-300">{{ $task->due_date?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '-' }}</td>
                                        <td class="px-4 py-3 align-top">
                                            <span class="inline-flex max-w-full rounded-full px-2.5 py-0.5 text-left text-xs font-semibold {{ $statusClass }}">
                                                {{ \App\Models\LeadTask::statusLabel($task->status) }}
                                            </span>
                                        </td>
                                        <td class="break-words px-4 py-3 align-top">
                                            @if($task->proposal)
                                                @if($task->proposal->pdf_path)
                                                    <a href="{{ route('inside-sales.quotations.pdf', $task) }}" class="font-semibold text-accent-600 hover:underline dark:text-accent-400">
                                                        {{ $task->proposal->proposal_number }}
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $task->proposal->proposal_number }}</span>
                                                @endif
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex flex-wrap items-center justify-end gap-2">
                                                @if($task->proposal)
                                                    <x-task-complete-button :task="$task" />
                                                    <x-icon-button as="a" icon="view" href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Open Task') }}" />
                                                @elseif($task->items_count > 0)
                                                    <x-icon-button as="a" variant="solid" icon="file-text"
                                                                   href="{{ route('inside-sales.quotations.create', $task) }}" title="{{ __('Create Quotation') }}" />
                                                    <x-icon-button as="a" icon="view" href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Open Task') }}" />
                                                @else
                                                    <x-icon-button as="a" variant="solid" icon="edit"
                                                                   href="{{ route('inside-sales.requests.show', $task) }}" title="{{ __('Work on Task') }}" />
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
        </div>
    </div>

    <script>
        (function () {
            var skeleton = document.querySelector('[data-inside-dashboard-root] [data-page-skeleton]');
            if (!skeleton) return;

            var hide = function () {
                skeleton.classList.add('hidden');
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    requestAnimationFrame(hide);
                }, { once: true });
            } else {
                requestAnimationFrame(hide);
            }

            window.addEventListener('pageshow', hide);
        })();
    </script>
</x-app-layout>
