<x-app-layout>
@php
    $isSimulation = filled($sizingProject->simulation_type);
    $simulation = $sizingProject->simulation_data ?? [];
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
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-content-primary sm:text-3xl">{{ $isSimulation ? __('Simulation Result') : __('Sizing Project') }}</h1>
            <x-status-badge color="{{ $statusColors[$sizingProject->status] ?? 'slate' }}">
                {{ $statuses[$sizingProject->status] ?? $sizingProject->status }}
            </x-status-badge>
            <span class="rounded-full border border-accent-200 bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-700 dark:border-accent-500/30 dark:bg-accent-500/10 dark:text-accent-300">
                {{ __('Sizing Type') }}: {{ \App\Models\SizingProject::sizingTypeLabel($sizingProject->sizing_type) }}
            </span>
            </div>
            @if($isSimulation)
                <p class="mt-1 text-sm font-medium text-slate-600 dark:text-slate-300">
                    {{ $sizingProject->project->project_name ?? __('Project') }}
                    @if($sizingProject->project?->customer)
                        <span class="text-slate-400">·</span> {{ $sizingProject->project->customer->name }}
                    @endif
                </p>
            @endif
        </div>
        <div class="flex items-center gap-2">
            @if($canManageWork ?? $sizingProject->canBeManagedBy(auth()->user()))
                <x-icon-button as="a" icon="edit" href="{{ route('teknisi.sizing-projects.edit', $sizingProject) }}" title="{{ __('Edit') }}" />
            @endif
            <x-back-button href="{{ route('teknisi.sizing-projects.index', ['type' => $sizingProject->sizing_type]) }}" />
        </div>
    </div>

    @if($isSimulation && $sizingProject->simulation_type === 'vicon')
        @include('teknisi.sizing-projects._vicon-result', ['sizing' => $sizingProject, 'plan' => $simulation])
    @elseif($isSimulation)
        @php
            $simNumber = function ($value) {
                $clean = preg_replace('/[^0-9,.]/', '', (string) $value);

                return (float) str_replace(',', '.', (string) $clean);
            };
            $panelCount = max(0, (int) ($simulation['panel_count'] ?? 0));
            $hasBattery = $simNumber($simulation['battery_kwh'] ?? 0) > 0;
            $usesGrid = ! str_contains(strtolower((string) ($simulation['system'] ?? '')), 'off');
            $shownPanels = min($panelCount, 6);
            $batteryModules = (int) ($simulation['battery_modules'] ?? 0);
            if ($batteryModules < 1 && $hasBattery) {
                $batteryModules = max(1, min(6, (int) ceil($simNumber($simulation['battery_kwh'] ?? 0) / 2.56)));
            }
            $inverterCount = max(1, (int) ($simulation['inverter_count'] ?? 1));
        @endphp
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <div class="grid grid-cols-1 lg:grid-cols-[1.05fr_.95fr]">
                <div class="flex min-h-[280px] flex-col items-center justify-center bg-slate-50 p-5 dark:bg-slate-900/50 sm:p-8">
                    <div class="w-full max-w-[560px]">
                    <div class="plts-house3d">
                    <div data-plts-house-3d data-panels="{{ $panelCount }}" data-batteries="{{ $batteryModules }}" data-inverters="{{ $inverterCount }}" data-grid="{{ $usesGrid ? '1' : '0' }}" data-space="{{ $simulation['panel_location'] ?? 'genteng' }}" hidden></div>
                    </div>
                    </div>
                    <p class="mt-2 hidden text-center text-xs font-medium text-content-tertiary" data-plts-3d-hint>{{ __('Drag to rotate, scroll to zoom') }}</p>
                    <p class="mt-4 text-center text-xs font-medium text-content-tertiary">
                        {{ $panelCount }} {{ __('panels') }}
                        @if(filled($simulation['panel_wp'] ?? null))
                            × {{ $simulation['panel_wp'] }} Wp
                        @endif
                        @if($hasBattery)
                            · {{ $simulation['battery_kwh'] }}
                        @endif
                        @if(filled($simulation['inverter_kw'] ?? null))
                            · {{ $simulation['inverter_kw'] }} {{ __('Inverter') }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-col justify-center p-5 sm:p-8">
                    <span class="w-fit rounded-full border border-accent-200 bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-700 dark:border-accent-500/30 dark:bg-accent-500/10 dark:text-accent-300">
                        {{ __('PLTS Simulation') }} · {{ strtoupper($sizingProject->simulation_type) }}
                    </span>
                    <h2 class="mt-4 text-2xl font-bold text-content-primary">
                        {{ $simulation['system'] ?? __('Solar power system') }}
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-content-secondary">
                        {{ $simulation['summary'] ?? $sizingProject->recommendation ?? __('Solar sizing recommendation based on the simulation inputs.') }}
                    </p>

                    <dl class="mt-6 grid grid-cols-2 gap-x-5 gap-y-5 border-t border-slate-200 pt-5 dark:border-slate-700">
                        @foreach ([
                            __('Solar panel capacity') => $simulation['panel_kwp'] ?? null,
                            __('Panel quantity') => isset($simulation['panel_count']) ? $simulation['panel_count'].' '.__('panels') : null,
                            __('Panel location') => $simulation['panel_location_label'] ?? null,
                            __('Battery capacity') => $simulation['battery_kwh'] ?? null,
                            __('Inverter capacity') => isset($simulation['inverter_count'], $simulation['inverter_kw'])
                                ? ($simulation['inverter_count'] > 1 ? $simulation['inverter_count'].' × ' : '').$simulation['inverter_kw']
                                : ($simulation['inverter_kw'] ?? null),
                        ] as $label => $value)
                            @if(filled($value))
                                <div>
                                    <dt class="text-xs font-medium text-content-secondary">{{ $label }}</dt>
                                    <dd class="mt-1 text-lg font-bold tabular-nums text-content-primary">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            </div>

            <div class="grid grid-cols-1 divide-y divide-slate-200 border-t border-slate-200 dark:divide-slate-700 dark:border-slate-700 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                @foreach ([
                    __('Estimated installed cost') => $simulation['cost_range'] ?? null,
                    __('Estimated monthly savings') => $simulation['savings_monthly'] ?? null,
                    __('Estimated payback period') => $simulation['payback'] ?? null,
                    __('Required roof area') => $simulation['area_m2'] ?? null,
                ] as $label => $value)
                    @if(filled($value))
                        <div class="px-5 py-4 sm:border-b sm:border-slate-200 lg:border-b-0 lg:border-r lg:last:border-r-0 dark:sm:border-slate-700">
                            <dt class="text-xs font-medium text-content-secondary">{{ $label }}</dt>
                            <dd class="mt-1 text-base font-bold tabular-nums text-content-primary">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @else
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
                    <dd class="prose prose-sm prose-3dy mt-1 max-w-none whitespace-pre-line">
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
    @endif
</div>
@if($isSimulation && $sizingProject->simulation_type !== 'vicon')
    @include('teknisi.sizing-projects._plts-house-3d-script')
@endif
</x-app-layout>
