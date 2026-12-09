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
            <x-icon-button as="a" icon="edit" href="{{ route('teknisi.sizing-projects.edit', $sizingProject) }}" title="{{ __('Edit') }}" />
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
                    <svg id="sizing-house-illustration" viewBox="0 0 520 340" class="h-auto w-full max-w-[560px] text-content-secondary" role="img" aria-labelledby="sizing-house-title sizing-house-description">
                        <title id="sizing-house-title">{{ __('Solar home simulation') }}</title>
                        <desc id="sizing-house-description">{{ __('Illustration of a house with rooftop solar panels, inverter, and battery based on this sizing result.') }}</desc>
                        <defs>
                            <linearGradient id="solar-sky" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#e0f2fe"/>
                                <stop offset="1" stop-color="#f8fafc"/>
                            </linearGradient>
                            <linearGradient id="solar-panel" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#2563eb"/>
                                <stop offset="1" stop-color="#0f3f91"/>
                            </linearGradient>
                        </defs>
                        <rect x="14" y="12" width="492" height="316" rx="24" fill="url(#solar-sky)"/>
                        <circle cx="428" cy="74" r="31" fill="#fbbf24"/>
                        <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round">
                            <path d="M428 25v-9M428 132v-9M379 74h-9M486 74h-9M393 39l-7-7M470 116l-7-7M463 39l7-7M386 116l7-7"/>
                        </g>
                        <path d="M42 278h436" stroke="#94a3b8" stroke-width="3" stroke-linecap="round"/>
                        <path d="M74 151 191 67l118 84" fill="#b45335" stroke="#8f3825" stroke-width="5" stroke-linejoin="round"/>
                        <path d="M110 146 192 88l82 58" fill="#9a432c"/>
                        @for ($i = 0; $i < $shownPanels; $i++)
                            @php
                                $row = intdiv($i, 3);
                                $col = $i % 3;
                                $panelX = 150 + $col * 46 - $row * 8;
                                $panelY = 104 + $row * 23;
                            @endphp
                            <g transform="translate({{ $panelX }} {{ $panelY }}) skewX(-34)">
                                <rect width="40" height="25" rx="3" fill="url(#solar-panel)" stroke="#dbeafe" stroke-width="2"/>
                                <path d="M13 1v23M27 1v23M1 12.5h38" stroke="#bfdbfe" stroke-width="1.4"/>
                            </g>
                        @endfor
                        @if($panelCount > $shownPanels)
                            <text x="286" y="98" text-anchor="middle" fill="currentColor" font-size="13" font-weight="700">+{{ $panelCount - $shownPanels }}</text>
                        @endif
                        <path d="M94 151h196v126H94z" fill="#fffdf7" stroke="#d6d3d1" stroke-width="3"/>
                        <path d="M165 203h46v74h-46z" fill="#8b5e3c"/>
                        <circle cx="201" cy="240" r="2.5" fill="#fef3c7"/>
                        <path d="M112 177h37v39h-37zM235 177h37v39h-37z" fill="#bae6fd" stroke="#fff" stroke-width="5"/>
                        <path d="M130 178v37M112 196h37M253 178v37M235 196h37" stroke="#fff" stroke-width="3"/>
                        <path d="M298 155v44h43" fill="none" stroke="#2563eb" stroke-width="4" stroke-dasharray="7 7" stroke-linecap="round"/>
                        <path d="m334 193 9 6-9 6" fill="none" stroke="#2563eb" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="344" y="173" width="54" height="72" rx="9" fill="#fff" stroke="#cbd5e1" stroke-width="3"/>
                        <rect x="355" y="185" width="32" height="38" rx="5" fill="#1d4ed8"/>
                        <circle cx="371" cy="233" r="3" fill="#22c55e"/>
                        <text x="371" y="264" text-anchor="middle" fill="currentColor" font-size="12" font-weight="600">{{ __('Inverter') }}</text>
                        @if($hasBattery)
                            <path d="M399 209h15v30" fill="none" stroke="#16a34a" stroke-width="4" stroke-dasharray="6 6" stroke-linecap="round"/>
                            <path d="m408 234 6 8 6-8" fill="none" stroke="#16a34a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="418" y="239" width="48" height="32" rx="6" fill="#15803d"/>
                            <rect x="424" y="232" width="36" height="8" rx="3" fill="#166534"/>
                            <path d="M441 246v17M432 254h18" stroke="#dcfce7" stroke-width="3" stroke-linecap="round"/>
                            <text x="442" y="290" text-anchor="middle" fill="currentColor" font-size="12" font-weight="600">{{ __('Battery') }}</text>
                        @else
                            <rect x="418" y="239" width="48" height="32" rx="6" fill="none" stroke="#94a3b8" stroke-width="2" stroke-dasharray="5 5"/>
                            <path d="M432 247 452 263M452 247 432 263" stroke="#94a3b8" stroke-width="3" stroke-linecap="round"/>
                            <text x="442" y="290" text-anchor="middle" fill="currentColor" font-size="12" font-weight="600">{{ __('No battery') }}</text>
                        @endif
                        <rect x="32" y="292" width="456" height="24" rx="12" fill="#fff" fill-opacity=".92"/>
                        <circle cx="49" cy="304" r="5" fill="#2563eb"/>
                        <text x="61" y="308" fill="currentColor" font-size="12" font-weight="600">{{ __('Solar panels') }}</text>
                        @if($hasBattery)
                            <circle cx="165" cy="304" r="5" fill="#16a34a"/>
                            <text x="177" y="308" fill="currentColor" font-size="12" font-weight="600">{{ __('Battery') }}</text>
                        @endif
                        @if($usesGrid)
                            <circle cx="{{ $hasBattery ? 262 : 165 }}" cy="304" r="5" fill="#f59e0b"/>
                            <text x="{{ $hasBattery ? 274 : 177 }}" y="308" fill="currentColor" font-size="12" font-weight="600">PLN</text>
                        @endif
                    </svg>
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
    @endif
</div>
@if($isSimulation && $sizingProject->simulation_type !== 'vicon')
    @include('teknisi.sizing-projects._plts-house-3d-script')
@endif
</x-app-layout>
