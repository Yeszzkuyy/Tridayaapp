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
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <h1 class="text-3xl font-bold text-slate-800 dark:text-slate-100">{{ __('Sizing Project') }}</h1>
            <x-status-badge color="{{ $statusColors[$sizingProject->status] ?? 'slate' }}">
                {{ $statuses[$sizingProject->status] ?? $sizingProject->status }}
            </x-status-badge>
        </div>
        <div class="flex items-center gap-2">
            <x-icon-button as="a" icon="edit" href="{{ route('teknisi.sizing-projects.edit', $sizingProject) }}" title="{{ __('Edit') }}" />
            <x-icon-button as="a" icon="back" href="{{ route('teknisi.sizing-projects.index') }}" title="{{ __('Back') }}" />
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-600 p-6">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
            <div>
                <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ __('Project') }}</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-100">{{ $sizingProject->project->project_name ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ __('Customer') }}</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-100">{{ $sizingProject->project?->customer?->name ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ __('Sales PIC') }}</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-100">{{ $sizingProject->sales_pic ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ __('Quantity') }}</dt>
                <dd class="mt-1 text-sm text-slate-800 dark:text-slate-100">{{ $sizingProject->quantity ?? '—' }}</dd>
            </div>
        </dl>

        @if($sizingProject->simulation_type)
            @php $sim = $sizingProject->simulation_data ?? []; @endphp
            <div class="mt-6 rounded-xl border border-accent-200 bg-accent-50 p-4 dark:border-accent-500/30 dark:bg-accent-500/10">
                <dt class="text-xs font-semibold uppercase tracking-wider text-accent-700 dark:text-accent-300">
                    {{ __('Simulation') }} · {{ strtoupper($sizingProject->simulation_type) }}
                </dt>
                <div class="mt-3 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3">
                    @foreach ([
                        __('System') => $sim['system'] ?? null,
                        __('Panel') => $sim['panel_kwp'] ?? null,
                        __('Battery') => $sim['battery_kwh'] ?? null,
                        __('Inverter') => $sim['inverter_kw'] ?? null,
                        __('Estimated cost') => $sim['cost_range'] ?? null,
                        __('Monthly savings') => $sim['savings_monthly'] ?? null,
                        __('Payback') => $sim['payback'] ?? null,
                        __('Area') => $sim['area_m2'] ?? null,
                    ] as $label => $value)
                        @if($value)
                            <div>
                                <dt class="text-xs font-medium text-slate-500 dark:text-slate-300">{{ $label }}</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 mt-6">
            @php
                $sections = [
                    __('Customer Needs') => $sizingProject->customer_needs,
                    __('Recommendation') => $sizingProject->recommendation,
                    __('Specification') => $sizingProject->specifications,
                    __('Topology') => $sizingProject->topology,
                    __('Technical Notes') => $sizingProject->technical_notes,
                    __('Notes') => $sizingProject->notes,
                ];
            @endphp

            @foreach ($sections as $label => $value)
                <div>
                    <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ $label }}</dt>
                    <dd class="mt-1 text-sm text-slate-800 dark:text-slate-100 whitespace-pre-line">
                        {{ $value ?: '—' }}
                    </dd>
                </div>
            @endforeach
        </div>

        {{-- Hasil sizing — file yang sama juga tampil di menu Documents. --}}
        <div class="mt-6">
            <dt class="text-xs font-semibold text-slate-500 dark:text-slate-300 uppercase tracking-wider">{{ __('Attachments') }}</dt>
            <dd class="mt-2">
                @if(($sizingProject->documents ?? collect())->isNotEmpty())
                    <ul class="space-y-2">
                        @foreach($sizingProject->documents as $doc)
                            <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-600">
                                <span class="min-w-0 truncate text-slate-700 dark:text-slate-200">{{ $doc->file_name }}</span>
                                <span class="flex shrink-0 items-center gap-1.5">
                                    <x-file-preview :url="route('project-documents.preview', $doc)"
                                                    :download="route('project-documents.download', $doc)"
                                                    :name="$doc->file_name" />
                                    <x-icon-button as="a" icon="download" href="{{ route('project-documents.download', $doc) }}"
                                                   title="{{ __('Download') }}" />
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No attachments yet.') }}</p>
                @endif
            </dd>
        </div>
    </div>
</div>
</x-app-layout>