<x-app-layout>
    @php
        $tabMeta = [
            'new' => [
                'label' => __('New'),
                'hint' => __('Not started yet'),
                'icon' => 'inbox',
                'tone' => 'accent',
            ],
            'active' => [
                'label' => __('In progress'),
                'hint' => __('In progress / not finished'),
                'icon' => 'tools',
                'tone' => 'amber',
            ],
            'upcoming' => [
                'label' => __('Upcoming'),
                'hint' => __('Scheduled ahead'),
                'icon' => 'calendar',
                'tone' => 'violet',
            ],
            'done' => [
                'label' => __('Completed'),
                'hint' => __('Last 20 jobs'),
                'icon' => 'check-circle',
                'tone' => 'green',
            ],
        ];
        $toneClass = [
            'accent' => 'bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300',
            'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
            'violet' => 'bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
            'green' => 'bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-300',
        ];
        $dateOf = function ($value) {
            if (blank($value)) {
                return null;
            }

            return $value instanceof \DateTimeInterface
                ? \Illuminate\Support\Carbon::instance($value)
                : \Illuminate\Support\Carbon::parse($value);
        };
    @endphp

    <div class="px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-5xl">
            <div class="mb-5 flex items-start gap-3">
                <x-back-button href="{{ route('teknisi.dashboard') }}" />
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100 sm:text-3xl">
                        {{ __('My Tasks') }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Only work assigned to you. All engineer data is in Work.') }}
                    </p>
                </div>
            </div>

            {{-- Ringkasan + tab --}}
            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($tabMeta as $key => $meta)
                    <a href="{{ route('teknisi.tasks.index', ['tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif
                       class="group rounded-2xl border bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-800 {{ $tab === $key ? 'border-accent-500 ring-1 ring-accent-500' : 'border-slate-200 dark:border-slate-700' }}">
                        <div class="flex items-start justify-between gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $toneClass[$meta['tone']] }}">
                                <x-icon name="{{ $meta['icon'] }}" class="h-5 w-5" />
                            </span>
                            <span class="text-2xl font-extrabold tabular-nums text-slate-800 dark:text-slate-100">{{ $counts[$key] }}</span>
                        </div>
                        <p class="mt-3 text-sm font-bold text-slate-800 dark:text-slate-100">{{ $meta['label'] }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $meta['hint'] }}</p>
                    </a>
                @endforeach
            </div>

            {{-- Daftar tugas --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $tabMeta[$tab]['label'] }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $tabMeta[$tab]['hint'] }}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                        {{ $items->count() }}
                    </span>
                </div>

                @if ($items->isEmpty())
                    <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                            <x-icon name="{{ $tabMeta[$tab]['icon'] }}" class="h-7 w-7" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ $tab === 'new'
                                ? __('No incoming requests right now.')
                                : ($tab === 'active'
                                    ? __('No work in progress right now.')
                                    : ($tab === 'upcoming'
                                        ? __('No upcoming tasks yet.')
                                        : __('No completed work yet.'))) }}
                        </p>
                        <p class="mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Tasks from Sales or Lead Technician will appear here.') }}
                        </p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($items as $task)
                            @php
                                $date = $dateOf($task['date'] ?? null);
                                $requestType = $task['request_type'] ?? null;
                                $isReportJob = in_array($task['source'] ?? '', ['survey', 'installation'], true)
                                    || in_array($requestType, ['survey', 'installation'], true);
                                $isTechnicalResult = ($task['source'] ?? '') === 'request' && ! $isReportJob;
                            @endphp
                            <li>
                                <a href="{{ $task['url'] }}" wire:navigate.hover
                                   class="group flex flex-col gap-3 px-4 py-4 transition hover:bg-slate-50/80 dark:hover:bg-slate-700/30 sm:flex-row sm:items-center sm:gap-4">
                                    <div class="flex w-full shrink-0 items-center gap-3 sm:w-auto">
                                        <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            @if ($date)
                                                <span class="text-base font-extrabold leading-none tabular-nums">{{ $date->format('d') }}</span>
                                                <span class="mt-0.5 text-[10px] font-bold uppercase tracking-wider opacity-70">{{ $date->format('M') }}</span>
                                            @else
                                                <x-icon name="calendar" class="h-5 w-5 opacity-60" />
                                            @endif
                                        </span>
                                        <div class="min-w-0 sm:hidden">
                                            <p class="truncate text-sm font-semibold text-slate-800 group-hover:text-accent-600 dark:text-slate-100 dark:group-hover:text-accent-400">
                                                {{ $task['title'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="hidden flex-wrap items-center gap-1.5 sm:flex">
                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                                {{ $task['source_label'] ?? $task['type_label'] }}
                                            </span>
                                            <span class="text-xs text-slate-400">{{ $task['type_label'] }}</span>
                                            @if (! empty($task['is_urgent']))
                                                <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700 dark:bg-red-500/15 dark:text-red-300">
                                                    {{ __('Urgent') }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="hidden truncate text-sm font-semibold text-slate-800 group-hover:text-accent-600 dark:text-slate-100 dark:group-hover:text-accent-400 sm:block">
                                            {{ $task['title'] }}
                                        </p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $task['customer'] ?: '-' }}
                                            @if (! empty($task['project']))
                                                · {{ $task['project'] }}
                                            @endif
                                            @if (! empty($task['location']))
                                                · {{ $task['location'] }}
                                            @endif
                                        </p>
                                        @if ($isReportJob || $isTechnicalResult)
                                            <p class="mt-1 text-[11px] font-medium text-slate-400">
                                                {{ $isReportJob
                                                    ? __('Complete with a report upload on the task detail.')
                                                    : __('Complete by filling in the technical result on the task detail.') }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                                        <x-status-badge color="{{ $task['status_color'] ?? 'slate' }}">
                                            {{ $task['status_label'] ?? '-' }}
                                        </x-status-badge>
                                        @if ($date)
                                            <span class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">
                                                {{ $date->format('d M Y') }}
                                                @if (! empty($task['time']))
                                                    · {{ $task['time'] }}
                                                @endif
                                            </span>
                                        @endif
                                    </div>

                                    <span class="hidden shrink-0 text-slate-300 transition group-hover:text-accent-500 dark:text-slate-600 sm:block">
                                        <x-icon name="chevron-right" class="h-5 w-5" />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
