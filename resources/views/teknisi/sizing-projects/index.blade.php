<x-app-layout>
@php
    $statuses = [
        'draft' => __('Draft'),
        'in_progress' => __('In Progress'),
        'waiting_approval' => __('Waiting Approval'),
        'completed' => __('Completed'),
    ];

    $statusColors = [
        'draft' => 'slate',
        'in_progress' => 'yellow',
        'waiting_approval' => 'orange',
        'completed' => 'green',
    ];

    $typeTabs = [
        'electric' => [
            'label' => __('Electric'),
            'icon' => 'bolt',
            'desc' => __('Electrical sizing for panels, batteries, and power distribution.'),
        ],
        'video_conference' => [
            'label' => __('Video Conference'),
            'icon' => 'camera',
            'desc' => __('Room sizing for screen, camera, microphone, and network needs.'),
        ],
    ];
@endphp

<div class="px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100 sm:text-3xl">{{ __('Sizing') }}</h1>
        <div class="flex items-center gap-2">
            @can('manage-technician')
                <x-icon-button as="a" variant="solid" reveal icon="add"
                               href="{{ route('teknisi.sizing-projects.create', ['sizing_type' => $type]) }}"
                               label="{{ __('Add Sizing') }}" title="{{ __('Add Sizing') }}"
                               class="shrink-0" />
            @endcan
        </div>
    </div>

    <x-request-hub-tabs :tabs="$typeTabs" :active="$type" :counts="$typeCounts"
                        route-name="teknisi.sizing-projects.index" :show-zero="true"
                        param="type" :aria-label="__('Sizing Type')" />

    <div class="mb-6 text-center">
        <p class="mx-auto max-w-lg text-sm text-slate-500 dark:text-slate-400">
            {{ $typeTabs[$type]['desc'] }}
        </p>
    </div>

    @if($type === 'electric')
        @can('view-technician')
            <div class="mb-4 flex flex-col gap-3 rounded-2xl border border-accent-200 bg-accent-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-accent-500/25 dark:bg-slate-800">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-accent-600 text-white shadow-sm shadow-accent-500/25" aria-hidden="true">
                        <x-icon name="sun" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Simulasi PLTS') }}</p>
                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">{{ __('Estimate panels, batteries, and inverter needs.') }}</p>
                    </div>
                </div>

                <x-icon-button as="a" icon="sun" href="{{ route('teknisi.sizing-projects.simulasi') }}"
                               label="{{ __('Start simulation') }}" title="{{ __('PLTS Simulation') }}"
                               class="shrink-0" />
            </div>
        @endcan
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('teknisi.sizing-projects.index') }}"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="w-full sm:w-48">
            <label class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Status') }}</label>
            <x-glide-select name="status" size="field" :options="$statuses" :value="request('status', '')"
                            :empty-label="__('All Statuses')" autosubmit />
        </div>

        <div class="w-full sm:w-64">
            <label class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Project') }}</label>
            <x-glide-select name="project_id" size="field"
                            :options="$projects->mapWithKeys(fn ($p) => [$p->id => $p->project_name.($p->customer ? ' - '.$p->customer->name : '')])"
                            :value="request('project_id', '')" :empty-label="__('All Projects')" autosubmit />
        </div>

        @if (request()->filled('status') || request()->filled('project_id'))
            <x-icon-button as="a" icon="reset" href="{{ route('teknisi.sizing-projects.index', ['type' => $type]) }}" title="{{ __('Reset') }}" />
        @endif
    </form>

    {{-- List --}}
    <div class="overflow-x-auto">
        <table class="w-full border-separate border-spacing-y-2 text-left">
            <thead>
                <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <th class="px-5 py-3 first:rounded-l-xl last:rounded-r-xl bg-slate-50/80 dark:bg-slate-800/50">{{ __('Project') }}</th>
                    <th class="px-5 py-3 first:rounded-l-xl last:rounded-r-xl bg-slate-50/80 dark:bg-slate-800/50 text-center">{{ __('Quantity') }}</th>
                    <th class="px-5 py-3 first:rounded-l-xl last:rounded-r-xl bg-slate-50/80 dark:bg-slate-800/50">{{ __('Status') }}</th>
                    <th class="px-5 py-3 first:rounded-l-xl last:rounded-r-xl bg-slate-50/80 dark:bg-slate-800/50 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sizings as $sizing)
                    <tr class="group rounded-xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-slate-700/60 dark:bg-slate-800 dark:hover:border-slate-600">
                        <td class="px-5 py-4 first:rounded-l-xl last:rounded-r-xl max-w-[320px]">
                            <a href="{{ route('teknisi.sizing-projects.show', $sizing) }}"
                               class="block truncate font-medium text-slate-800 transition-colors hover:text-accent-600 dark:text-slate-100 dark:hover:text-accent-400"
                               title="{{ $sizing->project->project_name ?? '-' }}">
                                {{ $sizing->project->project_name ?? '-' }}
                            </a>
                            <p class="mt-0.5 truncate text-xs font-normal text-slate-400 dark:text-slate-400">
                                {{ $sizing->project?->customer?->name ?? '-' }}
                            </p>
                        </td>
                        <td class="px-5 py-4 first:rounded-l-xl last:rounded-r-xl text-center text-sm tabular-nums text-slate-600 dark:text-slate-300">
                            {{ $sizing->quantity ?? '-' }}
                        </td>
                        <td class="px-5 py-4 first:rounded-l-xl last:rounded-r-xl">
                            <x-status-badge color="{{ $statusColors[$sizing->status] ?? 'slate' }}">
                                {{ $statuses[$sizing->status] ?? $sizing->status }}
                            </x-status-badge>
                        </td>
                        <td class="px-5 py-4 first:rounded-l-xl last:rounded-r-xl text-right">
                            <div class="flex items-center justify-end gap-2">
                                <x-icon-button as="a" icon="view" href="{{ route('teknisi.sizing-projects.show', $sizing) }}" title="{{ __('View') }}" />
                                <x-icon-button as="a" icon="edit" href="{{ route('teknisi.sizing-projects.edit', $sizing) }}" title="{{ __('Edit') }}" />
                                <form action="{{ route('teknisi.sizing-projects.destroy', $sizing) }}" method="POST"
                                      data-confirm="{{ __('Delete this sizing project?') }}" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button icon="delete" type="submit" title="{{ __('Delete') }}" />
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-700">
                                <x-icon name="{{ $typeTabs[$type]['icon'] }}" class="h-6 w-6 text-slate-400" />
                            </div>
                            <p class="mt-3 text-sm font-medium text-slate-500 dark:text-slate-300">{{ __('No sizing of this type yet.') }}</p>
                            <p class="mt-1 text-xs text-slate-400 dark:text-slate-400">{{ __('Add sizing from a project to see it here.') }}</p>
                            @can('manage-technician')
                                <div class="mt-4">
                                    <x-icon-button as="a" variant="solid" icon="add"
                                                   href="{{ route('teknisi.sizing-projects.create', ['sizing_type' => $type]) }}"
                                                   label="{{ __('Add Sizing') }}" title="{{ __('Add Sizing') }}" />
                                </div>
                            @endcan
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($sizings->hasPages())
        <div class="mt-4 p-4">{{ $sizings->links() }}</div>
    @endif
</div>
</x-app-layout>
