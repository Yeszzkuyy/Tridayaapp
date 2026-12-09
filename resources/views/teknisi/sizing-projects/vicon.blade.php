<x-app-layout>
@php
    $projectOptions = $projects->mapWithKeys(fn ($p) => [$p->id => $p->project_name.($p->customer ? ' - '.$p->customer->name : '')]);
    $roomTypes = \App\Services\ViconRoomPlanner::roomTypes();
    $roomSizes = \App\Services\ViconRoomPlanner::roomSizes();
    $roomCapacities = \App\Services\ViconRoomPlanner::roomCapacities();
    $roomColors = \App\Services\ViconRoomPlanner::roomColors();
    $usages = \App\Services\ViconRoomPlanner::usages();
    $platforms = \App\Services\ViconRoomPlanner::platforms();
    $deviceTypes = \App\Services\ViconRoomPlanner::deviceTypes();
@endphp

<div class="px-4 sm:px-6 lg:px-8">
    <style>
    .vicon-step{display:none}
    .vicon-step.on{display:block;animation:viconIn .35s ease}
    @keyframes viconIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
    .vicon-opt{display:block;cursor:pointer;border:1.5px solid var(--card-border);border-radius:12px;padding:12px 14px;background:var(--card-bg);transition:border-color .2s,background .2s,box-shadow .2s}
    .vicon-opt[hidden],[data-device-guidance][hidden]{display:none}
    .vicon-device-grid{display:grid;gap:8px;grid-template-columns:1fr}
    @media(min-width:640px){.vicon-device-grid{grid-template-columns:repeat(var(--device-cols,3),minmax(0,1fr))}}
    .vicon-opt input{position:absolute;opacity:0;width:1px;height:1px}
    .vicon-opt:has(input:checked){border-color:rgb(var(--accent-500));background:rgb(var(--accent-500) / .08);box-shadow:0 0 0 1px rgb(var(--accent-500))}
    .dark .vicon-opt:has(input:checked){background:rgb(var(--accent-500) / .18)}
    .vicon-opt:focus-within{outline:3px solid rgb(var(--accent-500) / .35);outline-offset:2px}
    .vicon-size-card{position:relative;display:block;cursor:pointer;border:1.5px solid var(--card-border);border-radius:12px;background:var(--card-bg);padding:10px;transition:border-color .2s,box-shadow .2s,transform .2s}
    .vicon-size-card:hover{border-color:rgb(var(--accent-300));transform:translateY(-1px)}
    .vicon-size-card:has(input:checked){border-color:rgb(var(--accent-500));box-shadow:0 0 0 1px rgb(var(--accent-500))}
    .vicon-size-card:focus-within{outline:3px solid rgb(var(--accent-500) / .35);outline-offset:2px}
    .vicon-size-card input{position:absolute;opacity:0;width:1px;height:1px}
    .vicon-radio{display:flex;height:20px;width:20px;align-items:center;justify-content:center;border-radius:9999px;border:1.5px solid #cbd5e1;background:transparent;transition:background .2s,border-color .2s}
    .vicon-size-card:has(input:checked) .vicon-radio{background:rgb(var(--accent-600));border-color:rgb(var(--accent-600))}
    .vicon-check{opacity:0;transition:opacity .2s}
    .vicon-size-card:has(input:checked) .vicon-check{opacity:1}
    .vicon-thumb{filter:grayscale(1);opacity:.6;transition:filter .25s,opacity .25s}
    .vicon-thumb-img{filter:grayscale(1);opacity:.6;transition:filter .25s,opacity .25s}
    .vicon-size-card:has(input:checked) .vicon-thumb{filter:none;opacity:1}
    .vicon-size-card:has(input:checked) .vicon-thumb-img{filter:none;opacity:1}
    .vicon-pill{display:inline-flex;height:44px;align-items:center;justify-content:center;gap:8px;border-radius:9999px;padding:0 28px;font-size:14px;font-weight:600;transition:transform .2s,box-shadow .2s,background .2s}
    .vicon-pill:active{transform:scale(.97)}
    .vicon-pill:disabled{cursor:not-allowed;opacity:.45}
    .vicon-pill--back{border:1px solid var(--card-border);background:var(--card-bg);color:var(--text-primary);box-shadow:0 1px 2px rgb(15 23 42 / .06)}
    .vicon-pill--back:hover{background:var(--card-bg-hover)}
    .vicon-pill--next{background:rgb(var(--accent-600));color:#fff;box-shadow:0 8px 20px rgb(var(--accent-600) / .28)}
    .vicon-pill--next:hover{background:rgb(var(--accent-700));box-shadow:0 10px 24px rgb(var(--accent-600) / .35)}
    .vicon-breadcrumb{font-size:14px;font-weight:500;color:#64748b;transition:color .2s}
    .vicon-breadcrumb:hover{color:rgb(var(--accent-600))}
    .dark .vicon-breadcrumb{color:#94a3b8}
    .dark .vicon-breadcrumb:hover{color:rgb(var(--accent-300))}
    .vicon-badge{display:inline-flex;border-radius:9999px;background:rgb(var(--accent-500) / .10);padding:4px 10px;font-size:12px;font-weight:600;color:rgb(var(--accent-700))}
    .dark .vicon-badge{background:rgb(var(--accent-500) / .20);color:rgb(var(--accent-300))}
    .vicon-toggle{accent-color:rgb(var(--accent-600))}
    .vicon-preview{position:relative}
    [data-vicon-room-3d]{background:linear-gradient(180deg,#f8fafc 0%,#e2e8f0 100%)}
    .dark [data-vicon-room-3d]{background:linear-gradient(180deg,#0f172a 0%,#1e293b 100%)}
    @media (prefers-reduced-motion:reduce){.vicon-step.on{animation:none}.vicon-size-card,.vicon-pill,.vicon-thumb{transition:none}}
    .vicon-aside{position:static}
    .vic-room-bg{fill:var(--card-bg-hover)}
    .vic-room{fill:var(--card-bg);stroke:var(--card-border);stroke-width:1}
    .vic-display{fill:var(--accent-solid)}
    .vic-camera{fill:var(--text-primary)}
    .vic-camera-dot{fill:var(--card-bg)}
    .vic-table{fill:var(--card-bg-hover);stroke:var(--card-border);stroke-width:1}
    .vic-seat{fill:var(--text-tertiary)}
    .vic-mic{fill:#fbbf24;stroke:#b45309;stroke-width:1.5}
    .vic-mic-dot{fill:#fbbf24}
    .vic-label{fill:var(--text-secondary)}
    .vic-label-soft{fill:var(--text-tertiary)}
    </style>

    <div class="mx-auto max-w-5xl" style="padding-bottom:4rem">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <x-back-button href="{{ route('teknisi.sizing-projects.index', ['type' => 'video_conference']) }}" />
            <a href="{{ route('teknisi.sizing-projects.index', ['type' => 'video_conference']) }}"
               class="vicon-breadcrumb">
                {{ __('Sizing') }} / {{ __('Video Conference') }}
            </a>
        </div>

        <h1 class="sr-only">{{ __('Video Conference Room Configurator') }}</h1>

        <form method="POST" action="{{ route('teknisi.sizing-projects.vicon.store') }}" id="viconForm" novalidate>
            @csrf

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <div id="viconWizard">
                {{-- Step 1: room size --}}
                <div class="vicon-step on" data-step="0">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent-600 dark:text-accent-300">{{ __('Room Size') }}</p>
                        <h2 class="mt-2 font-outfit text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">{{ __('What size room are you setting up?') }}</h2>
                        <p class="mx-auto mt-2 max-w-xl text-sm italic text-slate-500 dark:text-slate-400">{{ __('Choose the option that best matches the seating capacity of your room.') }}</p>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($roomTypes as $value => $label)
                            <label class="vicon-size-card"
                                   data-vicon-card
                                   data-length="{{ $roomSizes[$value]['length'] }}"
                                   data-width="{{ $roomSizes[$value]['width'] }}"
                                   data-seats="{{ $roomSizes[$value]['seats'] }}"
                                   data-wall="{{ $roomColors[$value] }}">
                                <input type="radio" name="room_type" value="{{ $value }}" @checked($value === 'small')>
                                <span class="vicon-radio absolute" style="right:12px;top:12px">
                                    <svg class="vicon-check h-3 w-3 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m5 13 4 4L19 7"/>
                                    </svg>
                                </span>
                                <div class="relative flex items-center justify-center overflow-hidden rounded-lg bg-slate-50 p-2 dark:bg-slate-900/40" style="height:15rem">
                                    @include('teknisi.sizing-projects._vicon-room-thumb', ['seats' => $roomSizes[$value]['seats'], 'wallColor' => $roomColors[$value]])
                                    <img data-vicon-card-img alt="" class="vicon-thumb-img hidden absolute inset-0 h-full w-full object-contain p-2">
                                </div>
                                <div class="px-1 pb-1 pt-2">
                                    <b class="block text-base font-bold text-slate-900 dark:text-slate-100">{{ $roomCapacities[$value] }}</b>
                                    <span class="block text-sm font-normal text-slate-500 dark:text-slate-400">{{ $label }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-400 dark:text-slate-500">{{ $roomSizes[$value]['length'] }} × {{ $roomSizes[$value]['width'] }} m</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Step 2: usage & platform --}}
                <div class="vicon-step" data-step="1">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent-600 dark:text-accent-300">{{ __('Room Setup') }}</p>
                        <h2 class="mt-2 font-outfit text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">{{ __('How will the room be used?') }}</h2>
                        <p class="mx-auto mt-2 max-w-xl text-sm italic text-slate-500 dark:text-slate-400">{{ __('Pick the meeting style, platform, and room details.') }}</p>
                    </div>

                    <div class="mx-auto mt-6 max-w-2xl">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Usage') }}</span>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            @foreach ($usages as $value => $label)
                                <label class="vicon-opt">
                                    <input type="radio" name="usage" value="{{ $value }}" @checked($value === 'hybrid')>
                                    <b class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</b>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        {{ ['everyone' => __('Everyone joins on camera, including the back row.'), 'presenter' => __('One presenter, whiteboard, or table document.'), 'hybrid' => __('Discussion plus shared screen content.')][$value] }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <span class="mt-5 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Meeting platform') }}</span>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($platforms as $value => $label)
                                <label class="vicon-opt">
                                    <input type="radio" name="platform" value="{{ $value }}" @checked($value === 'teams')>
                                    <b class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</b>
                                </label>
                            @endforeach
                        </div>

                        <span class="mt-5 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Camera & audio setup') }}</span>
                        <div class="vicon-device-grid mt-2">
                            @foreach ($deviceTypes as $value => $label)
                                <label class="vicon-opt" data-device-choice="{{ $value }}" @if ($value === 'separate') hidden @endif>
                                    <input type="radio" name="device_type" value="{{ $value }}" @checked($value === 'auto')>
                                    <b class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</b>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        {{ ['auto' => __('Small rooms use a video bar; Medium Room and larger use a PTZ camera with a lens matched to the room.'), 'bar' => __('Camera, microphone, and speaker in one unit.'), 'separate' => __('PTZ camera with separate microphones and speakers. Available from Medium Room and larger.')][$value] }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p data-device-guidance class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400" hidden>{{ __('PTZ is recommended from Medium Room upward. The lens, camera count, and audio list follow the selected room size.') }}</p>

                        <div class="mt-4 space-y-2">
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                                <input type="checkbox" name="content_sharing" value="1" checked class="vicon-toggle mt-0.5 h-4 w-4 rounded border-slate-300">
                                <span>
                                    <b class="block text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('People share documents or slides') }}</b>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ __('Text must stay readable from the back row, so the screen gets bigger.') }}</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                                <input type="checkbox" name="dual_display" value="1" class="vicon-toggle mt-0.5 h-4 w-4 rounded border-slate-300">
                                <span>
                                    <b class="block text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('Two screens in the room') }}</b>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ __('One screen for people, one for shared content.') }}</span>
                                </span>
                            </label>
                        </div>

                        <div class="mt-4 max-w-xs">
                            <label for="ceiling_m" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Ceiling height') }}</label>
                            <select id="ceiling_m" name="ceiling_m"
                                    class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                <option value="2.5">2.5 m</option>
                                <option value="3" selected>3 m</option>
                                <option value="3.5">3.5 m</option>
                                <option value="4">4 m</option>
                                <option value="5">5 m</option>
                                <option value="6">6 m</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Step 3: review --}}
                <div class="vicon-step" data-step="2">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent-600 dark:text-accent-300">{{ __('Summary') }}</p>
                        <h2 class="mt-2 font-outfit text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">{{ __('Review your room') }}</h2>
                        <p class="mx-auto mt-2 max-w-xl text-sm italic text-slate-500 dark:text-slate-400">{{ __('Check the details before we calculate the recommendation.') }}</p>
                    </div>
                    <dl id="reviewList" data-auto-animate class="mx-auto mt-6 max-w-xl divide-y divide-slate-200 rounded-xl border border-slate-200 text-sm dark:divide-slate-700 dark:border-slate-700"></dl>
                </div>

                <p id="viconError" class="mx-auto mt-4 hidden max-w-xl rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-center text-xs text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300" role="alert"></p>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" id="viconBack" class="vicon-pill vicon-pill--back">{{ __('Back') }}</button>
                    <button type="button" id="viconNext" class="vicon-pill vicon-pill--next">{{ __('Next') }}</button>
                </div>

                {{-- Room preview --}}
                <div class="mx-auto mt-6 max-w-3xl">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Room preview') }}</h2>
                            <span id="roomTypePill" class="vicon-badge">{{ __('Small Room') }}</span>
                        </div>
                        <div data-vicon-illustration class="mt-3">
                            <svg id="roomArt" data-vicon-fallback viewBox="0 0 420 320" class="hidden h-auto w-full" role="img" aria-label="{{ __('Top view of the meeting room with display, table, and seats') }}"></svg>
                            <div id="room3d" data-vicon-room-3d data-length="5" data-width="4" data-seats="6" data-mics="0" data-speakers="0" data-dual="0" data-display-qty="1" data-display-in="65" data-ceiling="3" data-cameras="1" data-wall="{{ $roomColors['small'] }}" data-device="bar" data-room-type="small" data-mic-mode="table"
                                 class="hidden h-72 w-full rounded-xl sm:h-[26rem]" aria-hidden="true"></div>
                            <p data-vicon-3d-hint class="mt-2 hidden text-center text-xs text-slate-400 dark:text-slate-500">{{ __('Drag to rotate, scroll to zoom') }}</p>
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-200 pt-3 text-center dark:border-slate-700">
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Area') }}</dt>
                                <dd id="liveArea" class="text-base font-bold tabular-nums text-slate-800 dark:text-slate-100">-</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Seats') }}</dt>
                                <dd id="liveSeats" class="text-base font-bold tabular-nums text-slate-800 dark:text-slate-100">-</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Viewing distance') }}</dt>
                                <dd id="liveDistance" class="text-base font-bold tabular-nums text-slate-800 dark:text-slate-100">-</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-center text-xs text-slate-500 dark:text-slate-400">{{ __('The room preview follows your size and seat count. It is a planning illustration, not a product rendering.') }}</p>
                    </div>
                </div>

            </div>

            {{-- Result --}}
            <section id="viconResult" class="mt-6" hidden>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <span class="vicon-badge">{{ __('Recommended room setup') }}</span>
                            <h2 class="mt-3 text-xl font-bold text-slate-800 dark:text-slate-100 sm:text-2xl" id="resultTitle">-</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" id="resultSummary">-</p>
                        </div>
                        <button type="button" id="viconChange" class="vicon-pill vicon-pill--back shrink-0">{{ __('Change answers') }}</button>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" id="resultCards" data-auto-animate></div>

                    <p id="resultDevice" class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200"></p>

                    <div class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white px-4 dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
                        <details class="group py-3">
                            <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-3 text-sm font-semibold text-slate-800 [&::-webkit-details-marker]:hidden dark:text-slate-100">
                                <span>{{ __('Equipment details') }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-700">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:bg-slate-700/60 dark:text-slate-300">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">{{ __('Item') }}</th>
                                            <th class="px-3 py-2 text-center font-semibold">{{ __('Qty') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700" id="resultBom"></tbody>
                                </table>
                            </div>
                        </details>
                        <details class="group py-3">
                            <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-3 text-sm font-semibold text-slate-800 [&::-webkit-details-marker]:hidden dark:text-slate-100">
                                <span>{{ __('Room notes') }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <ul id="resultNotes" data-auto-animate class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300"></ul>
                        </details>
                    </div>

                    <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500 dark:bg-slate-900/40 dark:text-slate-400" id="resultAssumption"></p>

                    <div class="mt-5 border-t border-slate-200 pt-5 dark:border-slate-700">
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Save to Sizing Project') }}</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Choose the project for this room. The result will appear under Video Conference.') }}</p>
                        @can('manage-technician')
                            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                                <div class="w-full sm:max-w-sm">
                                    <x-glide-select name="project_id" :options="$projectOptions" size="field" :empty-label="__('Select project...')" />
                                </div>
                                <button type="submit" class="vicon-pill vicon-pill--next">{{ __('Save to Sizing') }}</button>
                            </div>
                        @else
                            <p class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('This result can be saved by the Lead Technician.') }}</p>
                        @endcan
                    </div>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    const form = document.getElementById('viconForm');
    if (!form) return;

    const previewUrl = @json(route('teknisi.sizing-projects.vicon.preview'));
    const steps = [...document.querySelectorAll('.vicon-step')];
    const wizard = document.getElementById('viconWizard');
    const backBtn = document.getElementById('viconBack');
    const nextBtn = document.getElementById('viconNext');
    const errorBox = document.getElementById('viconError');
    const result = document.getElementById('viconResult');
    const reviewList = document.getElementById('reviewList');

    let step = 0;
    let plan = null;

    const val = (name) => form.elements[name] ? form.elements[name].value : '';
    const checked = (name) => {
        const el = form.querySelector('input[name="' + name + '"]:checked');
        return el ? el.value : '';
    };
    const fmt = (value, suffix = '') => {
        const n = Number(value);
        if (!isFinite(n)) return '-';
        return (Math.round(n * 10) / 10).toLocaleString('id-ID') + suffix;
    };
    const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const roomTypeLabels = @json($roomTypes);
    const roomSizePresets = @json($roomSizes);
    const roomColorMap = @json($roomColors);
    const usageLabels = @json($usages);
    const platformLabels = @json($platforms);
    const deviceLabels = @json($deviceTypes);

    const preset = () => roomSizePresets[checked('room_type')] || roomSizePresets.small;
    const ptzRoomTypes = ['medium', 'large', 'alternative'];

    function syncDeviceChoices() {
        const roomType = checked('room_type');
        const ptzEligible = ptzRoomTypes.includes(roomType);
        const separateChoice = form.querySelector('[data-device-choice="separate"]');
        const guidance = form.querySelector('[data-device-guidance]');
        const grid = separateChoice ? separateChoice.parentElement : null;

        if (separateChoice) separateChoice.hidden = !ptzEligible;
        if (!ptzEligible && checked('device_type') === 'separate') {
            form.querySelector('input[name="device_type"][value="auto"]').checked = true;
        }
        if (grid) grid.style.setProperty('--device-cols', ptzEligible ? '3' : '2');
        if (guidance) {
            guidance.hidden = !ptzEligible;
            guidance.textContent = @json(__('PTZ is recommended from Medium Room upward. The lens, camera count, and audio list follow the selected room size.'));
        }
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.toggle('hidden', !message);
    }

    function showStep(next) {
        step = next;
        steps.forEach((el, i) => el.classList.toggle('on', i === step));
        backBtn.disabled = step === 0;
        nextBtn.classList.toggle('hidden', step === steps.length - 1);
        nextBtn.textContent = step === steps.length - 1 ? @json(__('See recommendation')) : @json(__('Next'));
        if (step === steps.length - 1) fillReview();
        showError('');
    }

    function fillReview() {
        const size = preset();
        const rows = [
            [@json(__('Room')), (roomTypeLabels[checked('room_type')] || '-') + ' · ' + fmt(size.length) + ' × ' + fmt(size.width) + ' m'],
            [@json(__('Seats')), fmt(size.seats)],
            [@json(__('Usage')), usageLabels[checked('usage')] || '-'],
            [@json(__('Platform')), platformLabels[checked('platform')] || '-'],
            [@json(__('Camera & audio setup')), deviceLabels[checked('device_type')] || '-'],
            [@json(__('Content sharing')), form.elements['content_sharing'].checked ? @json(__('Yes')) : @json(__('No'))],
            [@json(__('Two screens')), form.elements['dual_display'].checked ? @json(__('Yes')) : @json(__('No'))],
        ];
        reviewList.innerHTML = rows.map(([label, value]) => (
            '<div class="flex items-start justify-between gap-4 px-3 py-2.5">' +
            '<dt class="text-slate-500 dark:text-slate-400">' + esc(label) + '</dt>' +
            '<dd class="text-right font-semibold text-slate-800 dark:text-slate-100">' + esc(value) + '</dd>' +
            '</div>'
        )).join('');
    }

    function drawRoom() {
        const size = preset();
        const length = Math.max(2, Number(size.length) || 5);
        const width = Math.max(2, Number(size.width) || 4);
        const seats = Math.max(1, Math.min(40, Number(size.seats) || 6));
        const dual = form.elements['dual_display'].checked;
        const roomType = checked('room_type');
        const chosenDevice = checked('device_type') || 'auto';
        const ptzEligible = ptzRoomTypes.includes(roomType);
        const device = !ptzEligible && chosenDevice === 'separate'
            ? 'bar'
            : chosenDevice === 'auto'
                ? (ptzEligible ? 'separate' : 'bar')
                : chosenDevice;
        // Perkiraan mikrofon untuk pratinjau langsung. Backend memakai aturan
        // yang sama, jadi angka ini hanya untuk gambar sebelum "See recommendation".
        const estimateMics = () => {
            if (device === 'bar') return 0;
            if (roomType === 'alternative') return 2;
            if (roomType === 'large') return 3;
            return 2;
        };
        const micQty = plan && plan.audio
            ? Number(plan.audio.mic_qty) || 0
            : estimateMics();
        const micMode = plan && plan.audio
            ? plan.audio.mic_placement
            : (roomType === 'alternative' ? 'ceiling' : 'table');
        const speakerQty = plan && plan.audio
            ? Number(plan.audio.speaker_qty) || 0
            : (device === 'bar' ? 0 : (roomType === 'alternative' ? 4 : 2));

        const boxW = 340, boxH = 230, padTop = 42;
        const scale = Math.min(boxW / width, boxH / length);
        const rw = width * scale, rh = length * scale;
        const x = (420 - rw) / 2, y = padTop;

        // Meja memanjang ke arah layar (vertikal pada denah).
        const tableW = Math.min(Math.max(30, rw * 0.34), Math.max(20, rw - 10));
        const tableH = Math.min(Math.max(50, rh * 0.55), Math.max(20, rh - 10));
        const tableX = x + (rw - tableW) / 2, tableY = y + (rh - tableH) / 2 - 6;

        let s = '';
        s += '<rect x="' + (x - 12) + '" y="' + (y - 12) + '" width="' + (rw + 24) + '" height="' + (rh + 24) + '" rx="10" class="vic-room-bg"/>';
        s += '<rect x="' + x + '" y="' + y + '" width="' + rw + '" height="' + rh + '" rx="6" class="vic-room"/>';

        const innerW = Math.max(20, rw - 14);
        const displayW = dual ? Math.max(6, Math.min(innerW / 2 - 6, 120)) : Math.max(10, Math.min(innerW, 170));
        const gap = 10;
        const totalW = dual ? displayW * 2 + gap : displayW;
        let dx = x + (rw - totalW) / 2;
        for (let i = 0; i < (dual ? 2 : 1); i++) {
            s += '<rect x="' + dx + '" y="' + (y + 6) + '" width="' + displayW + '" height="10" rx="3" class="vic-display"/>';
            dx += displayW + gap;
        }
        s += '<rect x="' + (x + rw / 2 - 13) + '" y="' + (y + 20) + '" width="26" height="10" rx="5" class="vic-camera"/>';
        s += '<circle cx="' + (x + rw / 2) + '" cy="' + (y + 25) + '" r="3" class="vic-camera-dot"/>';

        s += '<rect x="' + tableX + '" y="' + tableY + '" width="' + tableW + '" height="' + tableH + '" rx="12" class="vic-table"/>';

        const leftCount = Math.ceil(seats / 2);
        const rightCount = seats - leftCount;
        const dot = (cx, cy) => '<circle cx="' + cx + '" cy="' + cy + '" r="5" class="vic-seat"/>';
        for (let i = 0; i < leftCount; i++) {
            const cy = tableY + ((i + 1) * tableH) / (leftCount + 1);
            s += dot(tableX - 11, cy);
        }
        for (let i = 0; i < rightCount; i++) {
            const cy = tableY + ((i + 1) * tableH) / (rightCount + 1);
            s += dot(tableX + tableW + 11, cy);
        }

        if (micQty > 0) {
            const count = Math.min(4, micQty);
            for (let i = 0; i < count; i++) {
                const cy = tableY + ((i + 1) * tableH) / (count + 1);
                s += '<circle cx="' + (tableX + tableW / 2) + '" cy="' + cy + '" r="6" class="vic-mic" stroke-width="1.5"/>';
            }
        }

        s += '<text x="' + (x + rw / 2) + '" y="' + (y + rh + 34) + '" text-anchor="middle" class="vic-label" font-size="12">' + esc(fmt(width)) + ' m × ' + esc(fmt(length)) + ' m</text>';
        s += '<text x="420" y="' + (y + 12) + '" text-anchor="end" class="vic-label-soft" font-size="11">' + @json(__('Display wall')) + '</text>';

        document.getElementById('roomArt').innerHTML = s;
        document.getElementById('liveArea').textContent = fmt(length * width, ' m²');
        document.getElementById('liveSeats').textContent = seats;
        document.getElementById('liveDistance').textContent = fmt(length, ' m');
        document.getElementById('roomTypePill').textContent = roomTypeLabels[checked('room_type')] || '-';

        const threeD = document.getElementById('room3d');
        if (threeD) {
            const data = {
                length: length,
                width: width,
                seats: seats,
                mics: micQty,
                speakers: speakerQty,
                dual: dual,
                displayQty: plan && plan.display ? Number(plan.display.qty) || 1 : (dual ? 2 : 1),
                displayIn: plan && plan.display ? Number(plan.display.size_in) || 65 : 65,
                ceiling: Number(val('ceiling_m')) || 3,
                cameras: plan && plan.camera ? Number(plan.camera.qty) || 1 : (roomType === 'alternative' && device !== 'bar' ? 2 : 1),
                wall: roomColorMap[checked('room_type')] || roomColorMap.small,
                platform: checked('platform') || (plan && plan.compute ? plan.compute.platform : ''),
                device: device,
                roomType: roomType,
                micMode: micMode,
            };
            threeD.dataset.length = data.length;
            threeD.dataset.width = data.width;
            threeD.dataset.seats = data.seats;
            threeD.dataset.mics = data.mics;
            threeD.dataset.dual = data.dual ? '1' : '0';
            threeD.dataset.displayQty = data.displayQty;
            threeD.dataset.displayIn = data.displayIn;
            threeD.dataset.ceiling = data.ceiling;
            threeD.dataset.cameras = data.cameras;
            threeD.dataset.wall = data.wall;
            threeD.dataset.platform = data.platform || '';
            threeD.dataset.device = data.device || '';
            if (window.Vicon3D) window.Vicon3D.update(threeD, data);
        }
    }

    function resultCard(label, value, note) {
        return '<div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">' +
            '<div class="text-xs font-medium text-slate-500 dark:text-slate-400">' + esc(label) + '</div>' +
            '<div class="mt-1 text-xl font-bold tabular-nums text-slate-800 dark:text-slate-100">' + esc(value) + '</div>' +
            (note ? '<p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">' + esc(note) + '</p>' : '') +
            '</div>';
    }

    function renderResult(data) {
        plan = data;
        document.getElementById('resultTitle').textContent = data.room.type_label + ' · ' + fmt(data.room.length_m) + ' × ' + fmt(data.room.width_m) + ' m';
        document.getElementById('resultSummary').textContent = data.summary;

        const micValue = data.audio.mic_qty > 0
            ? data.audio.mic_type + ' × ' + data.audio.mic_qty
            : @json(__('Built into the video bar'));
        const computeValue = data.compute.appliance_qty > 0
            ? @json(__('Room appliance + touch controller'))
            : @json(__('USB-C room hub (BYOD)'));

        document.getElementById('resultCards').innerHTML = [
            resultCard(@json(__('Display')), data.display.size_in + '" × ' + data.display.qty, data.display.note),
            resultCard(@json(__('Camera')), data.camera.type + ' × ' + data.camera.qty, data.camera.note),
            resultCard(@json(__('Audio')), micValue, data.audio.speaker_qty > 0 ? @json(__('Plus')) + ' ' + data.audio.speaker_qty + ' ' + @json(__('speaker')) : data.audio.note),
            resultCard(@json(__('Compute & network')), computeValue, data.network.drops + ' ' + @json(__('wired drop')) + ' · ≥ ' + data.network.bandwidth_mbps + ' Mbps'),
        ].join('');

        document.getElementById('resultBom').innerHTML = data.bom.map((row) => (
            '<tr>' +
            '<td class="px-3 py-2.5 align-top text-slate-700 dark:text-slate-200">' + esc(row.item) +
            (row.note ? '<span class="mt-0.5 block text-xs text-slate-400 dark:text-slate-500">' + esc(row.note) + '</span>' : '') +
            '</td>' +
            '<td class="px-3 py-2.5 text-center align-top font-semibold tabular-nums text-slate-800 dark:text-slate-100">' + esc(row.qty) + '</td>' +
            '</tr>'
        )).join('');

        document.getElementById('resultNotes').innerHTML = data.notes.map((note) => (
            '<li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-accent-500"></span><span>' + esc(note) + '</span></li>'
        )).join('');

        document.getElementById('resultAssumption').textContent = data.assumption;

        const deviceNote = data.device && data.device.note ? data.device.note : '';
        const deviceBox = document.getElementById('resultDevice');
        deviceBox.textContent = deviceNote;
        deviceBox.classList.toggle('hidden', !deviceNote);
        wizard.classList.add('hidden');
        result.hidden = false;
        drawRoom();
        result.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function requestPreview() {
        showError('');
        nextBtn.disabled = true;
        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: new FormData(form),
            });
            if (!response.ok) {
                const body = await response.json().catch(() => null);
                const first = body && body.errors ? Object.values(body.errors)[0] : null;
                throw new Error((first && first[0]) || @json(__('Please check the room data and try again.')));
            }
            renderResult(await response.json());
        } catch (error) {
            showError(error.message || @json(__('Could not calculate the recommendation. Please try again.')));
        } finally {
            nextBtn.disabled = false;
        }
    }

    backBtn.addEventListener('click', () => {
        if (step > 0) showStep(step - 1);
    });

    nextBtn.addEventListener('click', () => {
        if (step < steps.length - 1) {
            showStep(step + 1);
            return;
        }
        requestPreview();
    });


    document.getElementById('viconChange').addEventListener('click', () => {
        result.hidden = true;
        wizard.classList.remove('hidden');
        plan = null;
        showStep(0);
        syncDeviceChoices();
        drawRoom();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    form.addEventListener('input', drawRoom);
    form.addEventListener('change', (event) => {
        if (event.target.name === 'room_type') syncDeviceChoices();
        drawRoom();
    });

    form.addEventListener('submit', (event) => {
        if (!plan) {
            event.preventDefault();
            showError(@json(__('See the recommendation before saving.')));
            return;
        }
        if (!form.elements['project_id'] || !form.elements['project_id'].value) {
            event.preventDefault();
            showError(@json(__('Select a project before saving.')));
        }
    });

    showStep(0);
    syncDeviceChoices();
    drawRoom();
})();
</script>
@include('teknisi.sizing-projects._vicon-room-3d-script')
</x-app-layout>
