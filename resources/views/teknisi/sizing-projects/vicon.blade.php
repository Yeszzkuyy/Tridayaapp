<x-app-layout>
@php
    $projectOptions = $projects->mapWithKeys(fn ($p) => [$p->id => $p->project_name.($p->customer ? ' - '.$p->customer->name : '')]);
    $roomTypes = \App\Services\ViconRoomPlanner::roomTypes();
    $usages = \App\Services\ViconRoomPlanner::usages();
    $platforms = \App\Services\ViconRoomPlanner::platforms();
@endphp

<div class="px-4 sm:px-6 lg:px-8">
    <style>
    .vicon-step{display:none}
    .vicon-step.on{display:block;animation:viconIn .35s ease}
    @keyframes viconIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
    .vicon-opt{display:block;cursor:pointer;border:1.5px solid rgb(226 232 240);border-radius:14px;padding:12px 14px;background:#fff;transition:border-color .2s,background .2s,box-shadow .2s}
    .vicon-opt input{position:absolute;opacity:0;width:1px;height:1px}
    .vicon-opt:has(input:checked){border-color:rgb(2 132 199);background:rgb(240 249 255);box-shadow:0 0 0 1px rgb(2 132 199)}
    .dark .vicon-opt{border-color:rgb(51 65 85);background:rgb(30 41 59)}
    .dark .vicon-opt:has(input:checked){border-color:rgb(56 189 248);background:rgb(8 47 73 / .55);box-shadow:0 0 0 1px rgb(56 189 248)}
    .vicon-opt:focus-within{outline:3px solid rgb(56 189 248 / .45);outline-offset:2px}
    @media (prefers-reduced-motion:reduce){.vicon-step.on{animation:none}}
    .vicon-aside{position:static}
    @media (min-width:1024px){.vicon-aside{position:sticky;top:1rem}}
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

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-3">
            <x-back-button href="{{ route('teknisi.sizing-projects.index', ['type' => 'video_conference']) }}" />
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100 sm:text-3xl">{{ __('Video Conference Room Configurator') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Answer three short steps. The result is a brand-neutral room specification you can use with any video conference product.') }}</p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('teknisi.sizing-projects.vicon.store') }}" id="viconForm" novalidate>
        @csrf

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.05fr_.95fr]">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <div class="mb-5 flex gap-1.5" aria-hidden="true">
                    <span class="vicon-progress h-1.5 flex-1 rounded-full bg-accent-600" data-progress="0"></span>
                    <span class="vicon-progress h-1.5 flex-1 rounded-full bg-slate-200 dark:bg-slate-700" data-progress="1"></span>
                    <span class="vicon-progress h-1.5 flex-1 rounded-full bg-slate-200 dark:bg-slate-700" data-progress="2"></span>
                </div>

                {{-- Step 1: room profile --}}
                <div class="vicon-step on" data-step="0">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ __('Room profile') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Use the room dimensions, not the number of people alone. Display size and microphone count follow the floor area.') }}</p>

                    <div class="mt-4">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Room type') }}</span>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($roomTypes as $value => $label)
                                <label class="vicon-opt">
                                    <input type="radio" name="room_type" value="{{ $value }}" @checked($value === 'small')>
                                    <b class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</b>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        {{ ['huddle' => __('Up to 4 seats, quick calls'), 'small' => __('4-6 seats, one table'), 'medium' => __('6-10 seats, one or two tables'), 'large' => __('10-16 seats, long table'), 'training' => __('16+ seats, classroom style')][$value] }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div>
                            <label for="length_m" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Room length (m)') }}</label>
                            <input id="length_m" name="length_m" type="number" min="2" max="40" step="0.1" value="6" required
                                   class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Display wall to the back row.') }}</p>
                        </div>
                        <div>
                            <label for="width_m" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Room width (m)') }}</label>
                            <input id="width_m" name="width_m" type="number" min="2" max="30" step="0.1" value="4" required
                                   class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Display wall left to right.') }}</p>
                        </div>
                        <div>
                            <label for="seats" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Seats') }}</label>
                            <input id="seats" name="seats" type="number" min="1" max="100" step="1" value="6" required
                                   class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                        </div>
                        <div>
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

                {{-- Step 2: usage & platform --}}
                <div class="vicon-step" data-step="1">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ __('How the room is used') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('This decides the camera class and whether a second camera is needed.') }}</p>

                    <div class="mt-4 grid grid-cols-1 gap-2">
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

                    <div class="mt-4">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Meeting platform') }}</span>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($platforms as $value => $label)
                                <label class="vicon-opt">
                                    <input type="radio" name="platform" value="{{ $value }}" @checked($value === 'teams')>
                                    <b class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</b>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 space-y-2">
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                            <input type="checkbox" name="content_sharing" value="1" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span>
                                <b class="block text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('People share documents or slides') }}</b>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ __('Text must stay readable from the back row, so the screen gets bigger.') }}</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                            <input type="checkbox" name="dual_display" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span>
                                <b class="block text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('Two screens in the room') }}</b>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ __('One screen for people, one for shared content.') }}</span>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Step 3: review --}}
                <div class="vicon-step" data-step="2">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ __('Review the room') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Check the numbers before the recommendation is calculated.') }}</p>
                    <dl id="reviewList" class="mt-4 divide-y divide-slate-200 rounded-xl border border-slate-200 text-sm dark:divide-slate-700 dark:border-slate-700"></dl>
                    <div class="mt-4">
                        <x-primary-button type="button" id="viconPreview">{{ __('See recommendation') }}</x-primary-button>
                    </div>
                </div>

                <p id="viconError" class="mt-3 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300" role="alert"></p>

                <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-200 pt-4 dark:border-slate-700">
                    <x-icon-button icon="back" type="button" id="viconBack" label="{{ __('Back') }}" title="{{ __('Back') }}" />
                    <x-primary-button type="button" id="viconNext">{{ __('Next') }}</x-primary-button>
                </div>
            </div>

            <aside class="vicon-aside">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Room preview') }}</h2>
                        <span id="roomTypePill" class="rounded-full bg-accent-50 px-2.5 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/10 dark:text-accent-300">{{ __('Small Room') }}</span>
                    </div>
                    <div data-vicon-illustration class="mt-3">
                        <svg id="roomArt" data-vicon-fallback viewBox="0 0 420 320" class="h-auto w-full" role="img" aria-label="{{ __('Top view of the meeting room with display, table, and seats') }}"></svg>
                        <div id="room3d" data-vicon-room-3d data-length="6" data-width="4" data-seats="6" data-mics="0" data-dual="0" data-display-qty="1" data-display-in="65" data-ceiling="3"
                             class="hidden h-72 w-full" aria-hidden="true"></div>
                        <p data-vicon-3d-hint class="mt-2 hidden text-center text-xs text-slate-400 dark:text-slate-500">{{ __('Drag to rotate the room') }}</p>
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
                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ __('The room preview follows your size and seat count. It is a planning illustration, not a product rendering.') }}</p>
                </div>
            </aside>
        </div>

        {{-- Result --}}
        <section id="viconResult" class="mt-6" hidden>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <span class="inline-flex rounded-full bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-700 dark:bg-accent-500/10 dark:text-accent-300">{{ __('Recommended room setup') }}</span>
                        <h2 class="mt-3 text-xl font-bold text-slate-800 dark:text-slate-100 sm:text-2xl" id="resultTitle">-</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" id="resultSummary">-</p>
                    </div>
                    <x-icon-button icon="reset" type="button" id="viconChange" label="{{ __('Change answers') }}" title="{{ __('Change answers') }}" class="shrink-0" />
                </div>

                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" id="resultCards"></div>

                <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Bill of materials') }}</h3>
                        <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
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
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Room readiness notes') }}</h3>
                        <ul id="resultNotes" class="mt-2 space-y-2 text-sm text-slate-600 dark:text-slate-300"></ul>
                    </div>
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
                            <x-primary-button type="submit">{{ __('Save to Sizing') }}</x-primary-button>
                        </div>
                    @else
                        <p class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('This result can be saved by the Lead Technician.') }}</p>
                    @endcan
                </div>
            </div>
        </section>
    </form>
</div>

<script>
(function () {
    'use strict';

    const form = document.getElementById('viconForm');
    if (!form) return;

    const previewUrl = @json(route('teknisi.sizing-projects.vicon.preview'));
    const steps = [...document.querySelectorAll('.vicon-step')];
    const progress = [...document.querySelectorAll('[data-progress]')];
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
    const usageLabels = @json($usages);
    const platformLabels = @json($platforms);

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.toggle('hidden', !message);
    }

    function showStep(next) {
        step = next;
        steps.forEach((el, i) => el.classList.toggle('on', i === step));
        progress.forEach((el, i) => {
            el.classList.toggle('bg-accent-600', i <= step);
            el.classList.toggle('bg-slate-200', i > step);
            el.classList.toggle('dark:bg-slate-700', i > step);
        });
        backBtn.classList.toggle('hidden', step === 0);
        nextBtn.classList.toggle('hidden', step === steps.length - 1);
        if (step === steps.length - 1) fillReview();
        showError('');
    }

    function fillReview() {
        const rows = [
            [@json(__('Room')), (roomTypeLabels[checked('room_type')] || '-') + ' · ' + fmt(val('length_m')) + ' × ' + fmt(val('width_m')) + ' m'],
            [@json(__('Seats')), fmt(val('seats'))],
            [@json(__('Usage')), usageLabels[checked('usage')] || '-'],
            [@json(__('Platform')), platformLabels[checked('platform')] || '-'],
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
        const length = Math.max(2, Number(val('length_m')) || 6);
        const width = Math.max(2, Number(val('width_m')) || 4);
        const seats = Math.max(1, Math.min(40, Number(val('seats')) || 6));
        const dual = form.elements['dual_display'].checked;
        const micQty = plan && plan.audio ? Number(plan.audio.mic_qty) || 0 : 0;

        const boxW = 340, boxH = 230, padTop = 42;
        const scale = Math.min(boxW / width, boxH / length);
        const rw = width * scale, rh = length * scale;
        const x = (420 - rw) / 2, y = padTop;

        const tableW = Math.min(Math.max(40, rw * 0.5), Math.max(20, rw - 10));
        const tableH = Math.min(Math.max(40, rh * 0.34), Math.max(20, rh - 10));
        const tableX = x + (rw - tableW) / 2, tableY = y + (rh - tableH) / 2 - 6;

        let s = '';
        s += '<rect x="' + (x - 12) + '" y="' + (y - 12) + '" width="' + (rw + 24) + '" height="' + (rh + 24) + '" rx="10" class="vic-room-bg"/>';
        s += '<rect x="' + x + '" y="' + y + '" width="' + rw + '" height="' + rh + '" rx="6" class="vic-room"/>';

        // Display bar(s) on the top wall.
        const innerW = Math.max(20, rw - 14);
        const displayW = dual ? Math.max(6, Math.min(innerW / 2 - 6, 120)) : Math.max(10, Math.min(innerW, 170));
        const gap = 10;
        const totalW = dual ? displayW * 2 + gap : displayW;
        let dx = x + (rw - totalW) / 2;
        for (let i = 0; i < (dual ? 2 : 1); i++) {
            s += '<rect x="' + dx + '" y="' + (y + 6) + '" width="' + displayW + '" height="10" rx="3" class="vic-display"/>';
            dx += displayW + gap;
        }
        // Camera marker.
        s += '<rect x="' + (x + rw / 2 - 13) + '" y="' + (y + 20) + '" width="26" height="10" rx="5" class="vic-camera"/>';
        s += '<circle cx="' + (x + rw / 2) + '" cy="' + (y + 25) + '" r="3" class="vic-camera-dot"/>';

        // Table.
        s += '<rect x="' + tableX + '" y="' + tableY + '" width="' + tableW + '" height="' + tableH + '" rx="12" class="vic-table"/>';

        // Seats in two rows.
        const topCount = Math.ceil(seats / 2);
        const bottomCount = seats - topCount;
        const dot = (cx, cy) => '<circle cx="' + cx + '" cy="' + cy + '" r="5" class="vic-seat"/>';
        for (let i = 0; i < topCount; i++) {
            const cx = tableX + ((i + 1) * tableW) / (topCount + 1);
            s += dot(cx, tableY - 11);
        }
        for (let i = 0; i < bottomCount; i++) {
            const cx = tableX + ((i + 1) * tableW) / (bottomCount + 1);
            s += dot(cx, tableY + tableH + 11);
        }

        // Microphones on the table.
        if (micQty > 0) {
            const count = Math.min(4, micQty);
            for (let i = 0; i < count; i++) {
                const cx = tableX + ((i + 1) * tableW) / (count + 1);
                s += '<circle cx="' + cx + '" cy="' + (tableY + tableH / 2) + '" r="6" class="vic-mic" stroke-width="1.5"/>';
            }
        }

        // Dimension labels.
        s += '<text x="' + (x + rw / 2) + '" y="' + (y + rh + 34) + '" text-anchor="middle" class="vic-label" font-size="12">' + esc(fmt(width)) + ' m × ' + esc(fmt(length)) + ' m</text>';
        s += '<text x="420" y="' + (y + 12) + '" text-anchor="end" class="vic-label-soft" font-size="11">' + @json(__('Display wall')) + '</text>';

        document.getElementById('roomArt').innerHTML = s;
        document.getElementById('liveArea').textContent = fmt(length * width, ' m²');
        document.getElementById('liveSeats').textContent = seats;
        document.getElementById('liveDistance').textContent = fmt(length, ' m');
        const pill = document.getElementById('roomTypePill');
        pill.textContent = roomTypeLabels[checked('room_type')] || '-';

        const threeD = document.getElementById('room3d');
        if (threeD) {
            const data = {
                length: length,
                width: width,
                seats: seats,
                mics: micQty,
                dual: dual,
                displayQty: plan && plan.display ? Number(plan.display.qty) || 1 : (dual ? 2 : 1),
                displayIn: plan && plan.display ? Number(plan.display.size_in) || 65 : 65,
                ceiling: Number(val('ceiling_m')) || 3,
            };
            threeD.dataset.length = data.length;
            threeD.dataset.width = data.width;
            threeD.dataset.seats = data.seats;
            threeD.dataset.mics = data.mics;
            threeD.dataset.dual = data.dual ? '1' : '0';
            threeD.dataset.displayQty = data.displayQty;
            threeD.dataset.displayIn = data.displayIn;
            threeD.dataset.ceiling = data.ceiling;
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

    function validateStep() {
        if (step === 0) {
            const length = Number(val('length_m'));
            const width = Number(val('width_m'));
            const seats = Number(val('seats'));
            if (!(length >= 2 && length <= 40)) return @json(__('Room length must be between 2 and 40 metres.'));
            if (!(width >= 2 && width <= 30)) return @json(__('Room width must be between 2 and 30 metres.'));
            if (!(seats >= 1 && seats <= 100)) return @json(__('Seats must be between 1 and 100.'));
        }
        return null;
    }

    backBtn.addEventListener('click', () => {
        if (step > 0) showStep(step - 1);
    });

    nextBtn.addEventListener('click', () => {
        const problem = validateStep();
        if (problem) {
            showError(problem);
            return;
        }
        showStep(step + 1);
    });

    document.getElementById('viconPreview').addEventListener('click', requestPreview);

    document.getElementById('viconChange').addEventListener('click', () => {
        result.hidden = true;
        plan = null;
        showStep(0);
        drawRoom();
        document.getElementById('viconForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    const answerFields = ['room_type', 'length_m', 'width_m', 'ceiling_m', 'seats', 'usage', 'platform', 'content_sharing', 'dual_display'];
    const invalidate = (event) => {
        if (!plan) return;
        if (!event.target.name || !answerFields.includes(event.target.name)) return;
        plan = null;
        result.hidden = true;
    };

    form.addEventListener('input', (event) => { invalidate(event); drawRoom(); });
    form.addEventListener('change', (event) => { invalidate(event); drawRoom(); });

    // Keep the server-side save disabled until a recommendation exists.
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
    drawRoom();
})();
</script>
@include('teknisi.sizing-projects._vicon-room-3d-script')
</x-app-layout>
