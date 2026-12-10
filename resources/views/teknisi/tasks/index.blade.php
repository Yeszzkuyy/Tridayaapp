<x-app-layout>
    @php
        $tabMeta = [
            'new' => ['label' => __('New'), 'icon' => 'inbox'],
            'active' => ['label' => __('In progress'), 'icon' => 'tools'],
            'upcoming' => ['label' => __('Upcoming'), 'icon' => 'calendar'],
            'done' => ['label' => __('Completed'), 'icon' => 'check-circle'],
        ];

        $tabItems = [];
        foreach ($tabMeta as $key => $meta) {
            $tabItems[] = [
                'value' => $key,
                'label' => $meta['label'],
                'badge' => $counts[$key],
                'url' => route('teknisi.tasks.index', ['tab' => $key]),
            ];
        }

        $openTotal = $counts['new'] + $counts['active'] + $counts['upcoming'];

        $emptyText = [
            'new' => __('No incoming requests right now.'),
            'active' => __('No work in progress right now.'),
            'upcoming' => __('No upcoming tasks yet.'),
            'done' => __('No completed work yet.'),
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
            {{-- Header ringkas: judul + jumlah tugas terbuka --}}
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">
                    {{ __('My Tasks') }}
                </h1>
                <span class="rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:border-slate-700 dark:text-slate-300">
                    {{ $openTotal }} {{ __('active') }}
                </span>
            </div>

            {{-- Tab ringkas dengan jumlah tugas per kelompok --}}
            <nav class="mt-4 flex max-w-full gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1 scrollbar-none dark:bg-slate-700/70"
                 aria-label="{{ __('My Tasks') }}"
                 x-data
                 x-init="$nextTick(() => $el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest', inline: 'center' }))">
                @foreach ($tabItems as $item)
                    <a href="{{ $item['url'] }}" wire:navigate.hover
                       @if ($tab === $item['value']) aria-current="page" @endif
                       class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500 {{ $tab === $item['value']
                            ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                            : 'text-slate-500 hover:bg-slate-200 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-slate-100' }}">
                        <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold tabular-nums {{ $tab === $item['value']
                            ? 'bg-accent-600 text-white'
                            : 'bg-slate-200 text-slate-600 dark:bg-slate-600 dark:text-slate-200' }}">{{ $item['badge'] }}</span>
                    </a>
                @endforeach
            </nav>

            {{-- Daftar tugas: satu baris per tugas, tanggal di kiri --}}
            <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                @if ($items->isEmpty())
                    <div class="flex flex-col items-center justify-center px-4 py-12 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                            <x-icon name="{{ $tabMeta[$tab]['icon'] }}" class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ $emptyText[$tab] }}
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
                                $meta = collect([
                                    $task['type_label'] ?? null,
                                    $task['customer'] ?? null,
                                    $task['time'] ?? null,
                                ])->filter()->implode(' · ');
                            @endphp
                            <li>
                                <a href="{{ $task['url'] }}" wire:navigate.hover
                                   class="group flex items-center gap-3 px-3 py-3 transition-colors hover:bg-slate-50/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent-500 dark:hover:bg-slate-700/35 sm:px-4">
                                    <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-lg bg-accent-50 text-accent-700 dark:bg-accent-500/15 dark:text-accent-300">
                                        @if ($date)
                                            <span class="text-sm font-extrabold leading-none tabular-nums">{{ $date->format('d') }}</span>
                                            <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider">{{ $date->format('M') }}</span>
                                        @else
                                            <x-icon name="calendar" class="h-4 w-4 opacity-60" />
                                        @endif
                                    </span>

                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="truncate text-sm font-semibold text-slate-800 group-hover:text-accent-700 dark:text-slate-100 dark:group-hover:text-accent-300">
                                                {{ $task['title'] }}
                                            </span>
                                            <span class="flex shrink-0 items-center gap-1.5">
                                                @if (! empty($task['is_urgent']))
                                                    <span class="rounded-full bg-red-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-red-600 dark:bg-red-500/15 dark:text-red-300">
                                                        {{ __('Urgent') }}
                                                    </span>
                                                @endif
                                                <x-status-badge :color="$task['status_color'] ?? 'slate'">
                                                    {{ $task['status_label'] ?? '-' }}
                                                </x-status-badge>
                                            </span>
                                        </span>
                                        <span class="mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $meta !== '' ? $meta : '-' }}
                                        </span>
                                    </span>

                                    <span class="hidden shrink-0 text-slate-300 transition group-hover:text-accent-500 dark:text-slate-600 sm:block" aria-hidden="true">
                                        <x-icon name="chevron-right" class="h-4 w-4" />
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
