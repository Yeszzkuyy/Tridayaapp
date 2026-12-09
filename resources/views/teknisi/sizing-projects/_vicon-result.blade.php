@php
    $room = $plan['room'] ?? [];
    $display = $plan['display'] ?? [];
    $camera = $plan['camera'] ?? [];
    $audio = $plan['audio'] ?? [];
    $compute = $plan['compute'] ?? [];
    $network = $plan['network'] ?? [];

    $length = max(2, (float) ($room['length_m'] ?? 6));
    $width = max(2, (float) ($room['width_m'] ?? 4));
    $seats = max(0, (int) ($room['seats'] ?? 0));
    $seatDots = min($seats, 16);
    $leftCount = (int) ceil($seatDots / 2);
    $rightCount = $seatDots - $leftCount;

    $displayQty = max(1, (int) ($display['qty'] ?? 1));
    $micQty = min(4, max(0, (int) ($audio['mic_qty'] ?? 0)));

    $scale = min(380 / $width, 210 / $length);
    $rw = $width * $scale;
    $rh = $length * $scale;
    $rx = (520 - $rw) / 2;
    $ry = 62;

    $tableW = min(max(30, $rw * 0.34), max(20, $rw - 10));
    $tableH = min(max(50, $rh * 0.55), max(20, $rh - 10));
    $tableX = $rx + ($rw - $tableW) / 2;
    $tableY = $ry + ($rh - $tableH) / 2 - 4;

    $innerW = max(20, $rw - 14);
    $displayW = $displayQty > 1
        ? max(6, min($innerW / 2 - 6, 86))
        : max(10, min($innerW, 170));
    $displayGap = 10;
    $displayTotal = $displayW * $displayQty + $displayGap * ($displayQty - 1);
    $displayX = $rx + ($rw - $displayTotal) / 2;

    $fmt = fn ($value) => rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',');
@endphp

<style>
.vic-room-bg{fill:var(--card-bg-hover)}
.vic-room{fill:var(--card-bg);stroke:var(--card-border);stroke-width:1}
.vic-display{fill:var(--accent-solid)}
.vic-camera{fill:var(--text-primary)}
.vic-camera-dot{fill:var(--card-bg)}
.vic-table{fill:var(--card-bg-hover);stroke:var(--card-border);stroke-width:1}
.vic-seat{fill:var(--text-tertiary)}
.vic-mic{fill:#fbbf24;stroke:#b45309;stroke-width:1.5}
.vic-label{fill:var(--text-secondary)}
.vic-label-soft{fill:var(--text-tertiary)}
</style>

<div class="grid grid-cols-1 gap-4">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
        <div class="grid grid-cols-1 lg:grid-cols-[1.05fr_.95fr]">
            <div class="flex min-h-[280px] flex-col items-center justify-center bg-slate-50 p-5 dark:bg-slate-900/50 sm:p-8">
                <div data-vicon-illustration class="w-full max-w-[560px]">
                <svg data-vicon-fallback viewBox="0 0 520 340" class="hidden h-auto w-full" role="img" aria-labelledby="vicon-room-title vicon-room-desc">
                    <title id="vicon-room-title">{{ __('Video conference room layout') }}</title>
                    <desc id="vicon-room-desc">{{ __('Room preview with display, camera, table, seats, and microphones based on this configuration.') }}</desc>

                    <rect x="14" y="12" width="492" height="316" rx="24" class="vic-room-bg"/>

                    <rect x="{{ $rx }}" y="{{ $ry }}" width="{{ $rw }}" height="{{ $rh }}" rx="6"
                          class="vic-room"/>

                    @for ($i = 0; $i < $displayQty; $i++)
                        <rect x="{{ $displayX + $i * ($displayW + $displayGap) }}" y="{{ $ry + 7 }}"
                              width="{{ $displayW }}" height="10" rx="3" class="vic-display"/>
                    @endfor

                    <rect x="{{ $rx + $rw / 2 - 13 }}" y="{{ $ry + 21 }}" width="26" height="10" rx="5"
                          class="vic-camera"/>
                    <circle cx="{{ $rx + $rw / 2 }}" cy="{{ $ry + 26 }}" r="3" class="vic-camera-dot"/>

                    <rect x="{{ $tableX }}" y="{{ $tableY }}" width="{{ $tableW }}" height="{{ $tableH }}" rx="12"
                          class="vic-table"/>

                    @for ($i = 0; $i < $leftCount; $i++)
                        <circle cx="{{ $tableX - 12 }}" cy="{{ $tableY + (($i + 1) * $tableH) / ($leftCount + 1) }}"
                                r="6" class="vic-seat"/>
                    @endfor
                    @for ($i = 0; $i < $rightCount; $i++)
                        <circle cx="{{ $tableX + $tableW + 12 }}" cy="{{ $tableY + (($i + 1) * $tableH) / ($rightCount + 1) }}"
                                r="6" class="vic-seat"/>
                    @endfor

                    @for ($i = 0; $i < $micQty; $i++)
                        <circle cx="{{ $tableX + $tableW / 2 }}" cy="{{ $tableY + (($i + 1) * $tableH) / ($micQty + 1) }}"
                                r="6" class="vic-mic" stroke-width="1.5"/>
                    @endfor

                    <text x="{{ $rx + $rw / 2 }}" y="{{ $ry + $rh + 30 }}" text-anchor="middle"
                          class="vic-label" font-size="12">
                        {{ $fmt($width) }} m × {{ $fmt($length) }} m · {{ (int) round($width * $length) }} m²
                    </text>
                    <text x="{{ $rx + $rw - 4 }}" y="{{ $ry - 8 }}" text-anchor="end"
                          class="vic-label-soft" font-size="11">{{ __('Display wall') }}</text>

                    <g transform="translate(34 296)">
                        <circle cx="6" cy="6" r="5" class="vic-display"/>
                        <text x="18" y="10" class="vic-label" font-size="12">{{ __('Display') }}</text>
                        @if ($micQty > 0)
                            <circle cx="88" cy="6" r="5" class="vic-mic"/>
                            <text x="100" y="10" class="vic-label" font-size="12">{{ __('Microphone') }}</text>
                        @endif
                    </g>
                </svg>
                <div data-vicon-room-3d
                     data-length="{{ $length }}" data-width="{{ $width }}" data-seats="{{ $seats }}"
                     data-mics="{{ $micQty }}" data-speakers="{{ $audio['speaker_qty'] ?? 0 }}"
                     data-dual="{{ ($plan['usage']['dual_display'] ?? false) ? '1' : '0' }}"
                     data-display-qty="{{ $displayQty }}" data-display-in="{{ $display['size_in'] ?? 65 }}"
                     data-ceiling="{{ $room['ceiling_m'] ?? 3 }}"
                     data-cameras="{{ $camera['qty'] ?? 1 }}"
                     data-wall="{{ $room['wall_color'] ?? '#15803d' }}"
                     data-platform="{{ $compute['platform'] ?? '' }}"
                     data-device="{{ $plan['device']['resolved'] ?? '' }}"
                     data-room-type="{{ $room['type'] ?? 'small' }}"
                     data-mic-mode="{{ $audio['mic_placement'] ?? (($room['type'] ?? '') === 'alternative' ? 'ceiling' : 'table') }}"
                     class="hidden h-72 w-full rounded-xl sm:h-80" aria-hidden="true"></div>
                <p data-vicon-3d-hint class="mt-2 hidden text-center text-xs text-slate-400 dark:text-slate-500">{{ __('Drag to rotate, scroll to zoom') }}</p>
                </div>
                <p class="mt-4 text-center text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ $room['type_label'] ?? __('Video conference room') }}
                    · {{ $seats }} {{ __('seats') }}
                    @if (filled($room['view_distance_m'] ?? null))
                        · {{ __('Viewing distance') }} {{ $fmt($room['view_distance_m']) }} m
                    @endif
                </p>
            </div>

            <div class="flex flex-col justify-center p-5 sm:p-8">
                <span class="w-fit rounded-full border border-accent-200 bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-700 dark:border-accent-500/30 dark:bg-accent-500/10 dark:text-accent-300">
                    {{ __('Video Conference') }} · VICON
                </span>
                <h2 class="mt-4 text-2xl font-bold text-slate-800 dark:text-slate-100">
                    {{ $room['type_label'] ?? __('Video conference room') }}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    {{ $plan['summary'] ?? $sizing->recommendation ?? __('Room configuration recommendation.') }}
                </p>

                <dl class="mt-6 grid grid-cols-2 gap-x-5 gap-y-5 border-t border-slate-200 pt-5 dark:border-slate-700">
                    @foreach ([
                        __('Floor area') => filled($room['area_m2'] ?? null) ? $fmt($room['area_m2']).' m²' : null,
                        __('Seats') => filled($room['seats'] ?? null) ? $room['seats'] : null,
                        __('Viewing distance') => filled($room['view_distance_m'] ?? null) ? $fmt($room['view_distance_m']).' m' : null,
                        __('Ceiling') => filled($room['ceiling_m'] ?? null) ? $fmt($room['ceiling_m']).' m' : null,
                    ] as $label => $value)
                        @if (filled($value))
                            <div>
                                <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                                <dd class="mt-1 text-lg font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            </div>
        </div>

        <div class="grid grid-cols-1 divide-y divide-slate-200 border-t border-slate-200 dark:divide-slate-700 dark:border-slate-700 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
            @php
                $kpis = [
                    ['label' => __('Display'), 'value' => ($display['size_in'] ?? '-').'" × '.$displayQty, 'note' => $display['note'] ?? null],
                    ['label' => __('Camera'), 'value' => ($camera['type'] ?? '-').' × '.($camera['qty'] ?? 1), 'note' => $camera['note'] ?? null],
                    ['label' => __('Audio'), 'value' => $micQty > 0
                        ? ($audio['mic_type'] ?? '-').' × '.$micQty
                        : __('Built into the video bar'),
                        'note' => $audio['note'] ?? null],
                    ['label' => __('Compute & network'), 'value' => ($compute['platform_label'] ?? '-'),
                        'note' => ($network['drops'] ?? 1).' '.__('wired drop').' · ≥ '.($network['bandwidth_mbps'] ?? 10).' Mbps'],
                ];
            @endphp
            @foreach ($kpis as $kpi)
                <div class="px-5 py-4 sm:border-b sm:border-slate-200 lg:border-b-0 lg:border-r lg:last:border-r-0 dark:sm:border-slate-700">
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $kpi['label'] }}</dt>
                    <dd class="mt-1 text-base font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $kpi['value'] }}</dd>
                    @if (filled($kpi['note']))
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $kpi['note'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        @if (filled($plan['device']['note'] ?? null))
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                {{ $plan['device']['note'] }}
            </p>
        @endif

        <div class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800 sm:px-6">
            <details class="group py-4">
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
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse (($plan['bom'] ?? []) as $row)
                                <tr>
                                    <td class="px-3 py-2.5 align-top text-slate-700 dark:text-slate-200">
                                        {{ $row['item'] ?? '-' }}
                                        @if (filled($row['note'] ?? null))
                                            <span class="mt-0.5 block text-xs text-slate-400 dark:text-slate-500">{{ $row['note'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-center align-top font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ $row['qty'] ?? 1 }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('No items calculated.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
            <details class="group py-4">
                <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-3 text-sm font-semibold text-slate-800 [&::-webkit-details-marker]:hidden dark:text-slate-100">
                    <span>{{ __('Room notes') }}</span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </summary>
                <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                    @foreach (($plan['notes'] ?? []) as $note)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-accent-500"></span>
                            <span>{{ $note }}</span>
                        </li>
                    @endforeach
                </ul>
                @if (filled($plan['assumption'] ?? null))
                    <p class="mt-4 rounded-xl bg-slate-50 px-3 py-2.5 text-xs text-slate-500 dark:bg-slate-900/40 dark:text-slate-400">{{ $plan['assumption'] }}</p>
                @endif
            </details>
        </div>
    </div>
</div>

@include('teknisi.sizing-projects._vicon-room-3d-script')
