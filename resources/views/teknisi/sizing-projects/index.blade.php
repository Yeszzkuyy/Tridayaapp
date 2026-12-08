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
@endphp

<div class="px-4 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">{{ __('Sizing') }}</h1>
            <span class="rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:border-slate-700 dark:text-slate-300">
                {{ $sizings->total() }} {{ __('sizing') }}
            </span>
        </div>
        <div class="flex items-center gap-2">
            @can('view-technician')
                <x-icon-button as="a" icon="sparkles" label="{{ __('Simulasi PLTS') }}" title="{{ __('Simulasi PLTS') }}" href="{{ route('teknisi.sizing-projects.simulasi') }}" />
            @endcan
            @can('manage-technician')
                <x-icon-button as="a" variant="solid" reveal icon="add" href="{{ route('teknisi.sizing-projects.create') }}" label="{{ __('Add Sizing') }}" title="{{ __('Add Sizing') }}" />
            @endcan
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('teknisi.sizing-projects.index') }}"
          class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-4 mt-4 mb-4 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-48">
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Status') }}</label>
            <x-glide-select name="status" size="field" :options="$statuses" :value="request('status', '')"
                            :empty-label="__('All Statuses')" autosubmit />
        </div>

        <div class="w-full sm:w-64">
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Project') }}</label>
            <x-glide-select name="project_id" size="field"
                            :options="$projects->mapWithKeys(fn ($p) => [$p->id => $p->project_name.($p->customer ? ' - '.$p->customer->name : '')])"
                            :value="request('project_id', '')" :empty-label="__('All Projects')" autosubmit />
        </div>

        @if (request()->filled('status') || request()->filled('project_id'))
            <x-icon-button as="a" icon="reset" href="{{ route('teknisi.sizing-projects.index') }}" title="{{ __('Reset') }}" />
        @endif
    </form>

    {{-- Table --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-600">
                <thead class="bg-slate-50 dark:bg-slate-700">
                    <tr>
                        @php
                            $headers = [__('Project'), __('Customer'), __('Sizing Type'), __('Quantity'), __('Status'), __('Actions')];
                        @endphp
                        @foreach ($headers as $header)
                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-600">
                    @forelse ($sizings as $sizing)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50">
                            <td class="px-4 py-3 text-sm text-slate-800 dark:text-slate-100">
                                {{ $sizing->project->project_name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                                {{ $sizing->project?->customer?->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-sm font-medium text-content-primary">
                                {{ \App\Models\SizingProject::sizingTypeLabel($sizing->sizing_type) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                                {{ $sizing->quantity ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <x-status-badge color="{{ $statusColors[$sizing->status] ?? 'slate' }}">
                                    {{ $statuses[$sizing->status] ?? $sizing->status }}
                                </x-status-badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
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
                            <td colspan="6">
                                <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-50 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300" aria-hidden="true">
                                        <x-icon name="tools" class="h-7 w-7" />
                                    </span>
                                    <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('No sizing yet') }}</p>
                                    <p class="mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">{{ __('Add sizing from a project to see it here.') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        <div class="mt-4">{{ $sizings->links() }}</div>
        </div>
    </div>
</div>
</x-app-layout>
