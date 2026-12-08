<x-app-layout>
    @php
        $tabMeta = [
            'all' => ['label' => __('All'), 'icon' => 'grid'],
            'incoming' => ['label' => __('Incoming'), 'icon' => 'inbox'],
            'active' => ['label' => __('In progress'), 'icon' => 'tools'],
            'done' => ['label' => __('Completed'), 'icon' => 'check-circle'],
        ];

        $baseQuery = array_filter([
            'q' => $search ?: null,
            'type' => $type,
            'work_type' => $workTypeFilter,
            'project_scope' => $projectScope === 'all' ? null : $projectScope,
            'scope' => $scope === 'mine' ? 'mine' : null,
            'technician_id' => $technicianFilter,
        ]);

        $tabUrl = fn (string $key) => route('teknisi.work.index', array_merge($baseQuery, ['tab' => $key]));

        $typeOptions = [
            'request' => __('Sales Request'),
            'survey' => __('Survey'),
            'installation' => __('Installation'),
            'price' => __('Installation Price'),
        ];

        $workTypeOptions = $workTypes->mapWithKeys(fn ($workType) => [$workType->id => $workType->name])->all();
        $workTypeOptions['none'] = __('No technical field');
    @endphp

    <div class="px-4 sm:px-6 lg:px-8">
        {{-- Open header: title + total, no decorative subtitle. --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">{{ __('Work') }}</h1>
                <span class="rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:border-slate-700 dark:text-slate-300">
                    {{ $total }} {{ __('jobs') }}
                </span>
            </div>

            @can('manage-technician')
                <x-dropdown align="right" width="w-56">
                    <x-slot name="trigger">
                        <x-icon-button variant="solid" icon="add" label="{{ __('New') }}" title="{{ __('New') }}" />
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('teknisi.surveys.create')">{{ __('Add Survey') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('teknisi.instalasis.create')">{{ __('Add Installation') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('sales.price-requests.create')">{{ __('New Installation Price') }}</x-dropdown-link>
                    </x-slot>
                </x-dropdown>
            @endcan
        </div>

        {{-- Stage tabs --}}
        <nav class="mt-5 inline-flex max-w-full gap-1 overflow-x-auto rounded-2xl bg-slate-100 p-1.5 dark:bg-slate-700/80"
             aria-label="{{ __('Work stages') }}">
            @foreach($tabMeta as $key => $meta)
                <a href="{{ $tabUrl($key) }}" wire:navigate.hover
                   @if($tab === $key) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 sm:px-4 {{ $tab === $key
                        ? 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                        : 'text-slate-500 hover:bg-slate-200 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-slate-100' }}">
                    <x-icon name="{{ $meta['icon'] }}" class="h-4 w-4 {{ $tab === $key ? 'text-accent-600 dark:text-accent-400' : '' }}" />
                    <span class="whitespace-nowrap">{{ $meta['label'] }}</span>
                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full px-2 text-xs font-semibold tabular-nums {{ $tab === $key
                        ? 'bg-accent-100 text-accent-800 dark:bg-accent-900 dark:text-accent-200'
                        : 'bg-slate-200 text-slate-600 dark:bg-slate-600 dark:text-slate-200' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Filters --}}
        <div class="mt-4 rounded-2xl border border-slate-100 bg-white p-3 shadow-sm sm:p-4 dark:border-slate-800/60 dark:bg-slate-800/90">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <form method="GET" action="{{ route('teknisi.work.index') }}"
                      class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($scope === 'mine')
                        <input type="hidden" name="scope" value="mine">
                    @endif

                    <div class="relative min-w-0 flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input type="search" name="q" value="{{ $search }}"
                               placeholder="{{ __('Search job, customer, or location...') }}"
                               aria-label="{{ __('Search job, customer, or location') }}"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-accent-500 focus:ring-accent-500 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-100">
                    </div>

                    <div class="w-full sm:w-48">
                        <x-glide-select name="work_type" size="field" :options="$workTypeOptions" :value="$workTypeFilter ?? ''"
                                        :empty-label="__('All technical fields')" autosubmit />
                    </div>

                    <div class="w-full sm:w-48">
                        <x-glide-select name="type" size="field" :options="$typeOptions" :value="$type ?? ''"
                                        :empty-label="__('All job types')" autosubmit />
                    </div>

                    <div class="w-full sm:w-48">
                        <x-glide-select name="project_scope" size="field"
                                        :options="['project' => __('Linked to project'), 'non_project' => __('Non-project')]"
                                        :value="$projectScope === 'all' ? '' : $projectScope"
                                        :empty-label="__('All tasks')" autosubmit />
                    </div>

                    @if($canCoordinate)
                        <div class="w-full sm:w-48">
                            <x-glide-select name="technician_id" size="field" :options="$technicians->mapWithKeys(fn ($t) => [$t->id => $t->name])"
                                            :value="$technicianFilter === 'unassigned' ? 'unassigned' : ($technicianFilter ?? '')"
                                            :empty-label="__('All engineers')" autosubmit />
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <x-icon-button icon="filter" type="submit" title="{{ __('Filter') }}" />
                        <x-icon-button as="a" icon="reset" href="{{ route('teknisi.work.index', ['tab' => $tab]) }}" title="{{ __('Reset') }}" />
                    </div>
                </form>

                {{-- Scope: all engineers by default, "mine" is one click away. --}}
                <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1 dark:bg-slate-700/70"
                     role="group" aria-label="{{ __('Work scope') }}">
                    <a href="{{ route('teknisi.work.index', array_merge($baseQuery, ['tab' => $tab, 'scope' => null])) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ $scope === 'mine'
                            ? 'text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-slate-100'
                            : 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100' }}">
                        {{ __('All work') }}
                    </a>
                    <a href="{{ route('teknisi.work.index', array_merge($baseQuery, ['tab' => $tab, 'scope' => 'mine'])) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ $scope === 'mine'
                            ? 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                            : 'text-slate-500 hover:text-slate-800 dark:text-slate-300 dark:hover:text-slate-100' }}">
                        {{ __('My work') }}
                    </a>
                </div>
            </div>
        </div>

        {{-- Work list --}}
        <div class="mt-4 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90">
            @if($work->isEmpty())
                <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-50 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300" aria-hidden="true">
                        <x-icon name="clipboard-check" class="h-7 w-7" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('No work here yet') }}</p>
                    <p class="mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">
                        {{ $tab === 'incoming'
                            ? __('No incoming requests right now.')
                            : ($tab === 'done'
                                ? __('No completed work yet.')
                                : ($tab === 'active'
                                    ? __('No work in progress right now.')
                                    : __('No work matches this filter yet.'))) }}
                    </p>
                </div>
            @else
                <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                    @foreach($work as $row)
                        @php
                            $date = $row['date'];
                            $isMine = $row['is_mine'];
                        @endphp
                        <li>
                            <a href="{{ $row['url'] }}" wire:navigate.hover
                               class="group flex flex-col gap-3 p-4 transition-colors hover:bg-slate-50/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent-500 sm:flex-row sm:items-center sm:gap-4 dark:hover:bg-slate-700/35">

                                {{-- Date block --}}
                                @if($date)
                                    <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">
                                        <span class="text-sm font-extrabold leading-none tabular-nums">{{ $date->format('d') }}</span>
                                        <span class="mt-1 text-xs font-semibold uppercase tracking-wide">{{ $date->format('M') }}</span>
                                    </div>
                                @else
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-700/70 dark:text-slate-300">
                                        <x-icon name="clipboard-check" class="h-5 w-5" />
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="max-w-full truncate text-sm font-semibold text-slate-800 group-hover:text-accent-700 dark:text-slate-100 dark:group-hover:text-accent-300">
                                            {{ $row['title'] }}
                                        </p>
                                        @if($row['is_urgent'])
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300">{{ __('Urgent') }}</span>
                                        @endif
                                        @if($row['work_type_name'] ?? null)
                                            <span class="rounded-lg bg-accent-50 px-2 py-0.5 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">
                                                {{ $row['work_type_name'] }}
                                            </span>
                                        @endif
                                        @if($row['project_id'] ?? null)
                                            <span class="max-w-40 truncate rounded-lg bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">
                                                {{ $row['project_code'] ?: $row['project'] }}
                                            </span>
                                        @else
                                            <span class="rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-700/70 dark:text-slate-300">
                                                {{ __('Non-project') }}
                                            </span>
                                        @endif
                                        <span class="rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-700/70 dark:text-slate-300">
                                            {{ $row['type_label'] }}
                                        </span>
                                    </div>

                                    <p class="mt-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $row['customer'] ?: '-' }}
                                        @if($row['location'])
                                            <span class="text-slate-300 dark:text-slate-600">·</span> {{ $row['location'] }}
                                        @endif
                                        @if($row['time'])
                                            <span class="text-slate-300 dark:text-slate-600">·</span> {{ $row['time'] }}
                                        @endif
                                    </p>

                                    @if($row['technician_names'])
                                        <p class="mt-1 truncate text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ __('Engineer') }}: {{ $row['technician_names'] }}
                                            @if($isMine)
                                                <span class="ml-1 rounded-full bg-accent-50 px-2 py-0.5 text-xs font-semibold text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">{{ __('Mine') }}</span>
                                            @endif
                                        </p>
                                    @endif

                                    @if($row['requester'] ?? null)
                                        <p class="mt-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ __('Requested by') }}: {{ $row['requester'] }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                                    <x-status-badge :color="$row['status_color']">{{ $row['status_label'] }}</x-status-badge>
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition group-hover:border-accent-500 group-hover:bg-accent-600 group-hover:text-white dark:border-slate-700"
                                          aria-hidden="true">
                                        <x-icon name="chevron-right" class="h-4 w-4" />
                                    </span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if($work->hasPages())
            <div class="mt-4">{{ $work->links() }}</div>
        @endif
    </div>
</x-app-layout>
