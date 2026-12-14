<x-app-layout>
<div class="w-full space-y-8">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100">{{ __('Project') }}</h1>
            <span class="rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:border-slate-700 dark:text-slate-300">
                {{ $totalProjects ?? 0 }} {{ __('projects') }}
            </span>
        </div>
        <div class="flex gap-2">
            @if(auth()->user()->can('create', App\Models\Project::class))
                <x-icon-button as="a" variant="solid" reveal icon="add"
                               href="{{ route('customers.index', ['pick' => 'project']) }}"
                               label="{{ __('Add Project') }}" title="{{ __('Choose a customer first') }}" />
            @endif
        </div>
    </div>

    {{-- Tab & filter (FR-PROJ-03) --}}
    @php
        $projectTabs = [];
        if ($isTech || $isManager) {
            $projectTabs['all'] = __('All Projects');
        }
        if ($isTech) {
            $projectTabs['assigned'] = __('My Assigned Projects');
        }
        if ($isLeadTech || $isManager) {
            $projectTabs['unassigned'] = __('Unassigned Projects');
        }
        $projectTabs['sales'] = __('My Sales Projects');
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1.5 dark:bg-slate-700">
            @foreach($projectTabs as $key => $label)
                <a href="{{ route('projects.index', array_filter(['tab' => $key, 'status' => $statusFilter])) }}"
                   class="rounded-xl px-4 py-2 text-sm font-medium transition-colors {{ $tab === $key
                       ? 'bg-white text-slate-800 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                       : 'text-slate-500 hover:bg-slate-200 hover:text-slate-800 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('projects.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-glide-select name="status" size="field" class="w-44"
                            :options="$statuses->mapWithKeys(fn ($s) => [$s->id => $s->name])"
                            :value="$statusFilter ?? ''" :empty-label="__('All statuses')" autosubmit />
        </form>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-5 sm:p-6">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Total Projects') }}</p>
            <p class="mt-2 text-3xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $totalProjects ?? 0 }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-5 sm:p-6">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Active Projects (Open + Progress)') }}</p>
            <p class="mt-2 text-3xl font-bold text-green-600 dark:text-green-400 tabular-nums">{{ $activeProjects ?? 0 }}</p>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-slate-50 dark:bg-slate-700">
                    <tr>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Project') }}</th>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Customer') }}</th>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Jenis Pekerjaan') }}</th>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('PIC Engineer') }}</th>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Status') }}</th>
                        <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Progress') }}</th>
                        <th class="px-4 py-3.5 text-right text-xs uppercase tracking-wider text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-600">
                    @forelse($projects as $project)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition group">
                            <td class="px-4 py-5 font-semibold text-slate-800 dark:text-slate-100 max-w-[220px] truncate">{{ $project->project_name }}</td>
                            <td class="px-4 py-5 text-slate-600 dark:text-slate-300 max-w-[180px] truncate">{{ $project->customer?->name ?? '-' }}</td>
                            <td class="px-4 py-5 text-slate-600 dark:text-slate-300 max-w-[160px] truncate">{{ $project->workType?->name ?? '-' }}</td>
                            <td class="px-4 py-5 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $project->engineer?->name ?? ($project->pic_engineer ?: '-') }}
                            </td>
                            <td class="px-4 py-5 whitespace-nowrap">
                                <x-status-badge :color="$statusBadgeColors[$project->status?->name] ?? 'slate'">
                                    {{ $project->status?->name ?? __('Not Started') }}
                                </x-status-badge>
                            </td>
                            <td class="px-4 py-5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-20 h-2 bg-slate-200 dark:bg-slate-600 rounded-full overflow-hidden">
                                        <div class="h-full bg-accent-600 rounded-full" style="width: {{ $project->progress ?? 0 }}%"></div>
                                    </div>
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 tabular-nums">{{ $project->progress ?? 0 }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-5 whitespace-nowrap">
                                <div class="flex justify-end gap-1.5 opacity-60 group-hover:opacity-100 transition-opacity">
                                    <x-icon-button as="a" icon="customer" href="{{ route('customers.show', $project->customer_id) }}" title="{{ __('View customer') }}" />
                                    <x-icon-button as="a" icon="view" href="{{ route('projects.show', $project) }}" title="{{ __('Project detail') }}" />
                                    @can('update', $project)
                                        <x-icon-button as="a" icon="edit" href="{{ route('projects.edit', $project) }}" title="{{ __('Edit project') }}" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center text-slate-400 dark:text-slate-500">
                                {{ __('No projects found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        <div class="mt-4">{{ $projects->links() }}</div>
        </div>
    </div>
</div>
</x-app-layout>