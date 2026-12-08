@php
    $seats = max(2, min(20, (int) ($seats ?? 6)));
    $wall = $wallColor ?? '#15803d';
    $perSide = (int) ceil($seats / 2);

    // Proyeksi isometrik sederhana: u = lebar ruangan, v = panjang ruangan.
    $p = function (float $u, float $v): array {
        return [45 + 70 * $u + 55 * $v, 95 + 30 * $u - 26 * $v];
    };
    $pt = fn (array $point, float $lift = 0): string => number_format($point[0], 1, '.', '').','.number_format($point[1] - $lift, 1, '.', '');
    $poly = fn (array $points, float $lift = 0): string => implode(' ', array_map(fn ($point) => $pt($point, $lift), $points));
    $up = fn (array $point, float $by): array => [$point[0], $point[1] - $by];
    $quad = fn (array $a, array $b, array $c, array $d): string => $pt($a).' '.$pt($b).' '.$pt($c).' '.$pt($d);

    $floor = [$p(0, 0), $p(1, 0), $p(1, 1), $p(0, 1)];
    $backWall = [$p(0, 1), $p(1, 1), $p(1, 1), $p(0, 1)];
    $leftWall = [$p(0, 0), $p(0, 1), $p(0, 1), $p(0, 0)];

    $screenLeft = $p(0.30, 1);
    $screenRight = $p(0.70, 1);

    $tableU1 = 0.42;
    $tableU2 = 0.58;
    $tableV1 = 0.20;
    $tableV2 = 0.80;
    $tableLift = 16;
    $tableTop = [$p($tableU1, $tableV1), $p($tableU2, $tableV1), $p($tableU2, $tableV2), $p($tableU1, $tableV2)];
@endphp

<svg viewBox="30 34 160 104" class="vicon-thumb h-full w-full" role="img" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="vicon-thumb-floor" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#f5f5f4"/>
            <stop offset="1" stop-color="#d6d3d1"/>
        </linearGradient>
        <linearGradient id="vicon-thumb-screen" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#38bdf8"/>
            <stop offset="1" stop-color="#0369a1"/>
        </linearGradient>
    </defs>

    {{-- Lantai dan dinding potongan --}}
    <polygon points="{{ $poly($floor) }}" fill="url(#vicon-thumb-floor)" stroke="#a8a29e" stroke-width="0.8"/>
    {{-- Dinding belakang dan dinding kiri --}}
    <polygon points="{{ $quad($p(0, 1), $p(1, 1), $up($p(1, 1), 40), $up($p(0, 1), 40)) }}" fill="{{ $wall }}"/>
    <polygon points="{{ $quad($p(0, 0), $p(0, 1), $up($p(0, 1), 40), $up($p(0, 0), 40)) }}" fill="{{ $wall }}" opacity="0.86"/>

    {{-- Layar dan kamera di dinding belakang --}}
    <polygon points="{{ $quad($up($screenLeft, 7), $up($screenRight, 7), $up($screenRight, 31), $up($screenLeft, 31)) }}"
             fill="#0f172a" stroke="#020617" stroke-width="1"/>
    <polygon points="{{ $quad($up($screenLeft, 9), $up($screenRight, 9), $up($screenRight, 29), $up($screenLeft, 29)) }}"
             fill="url(#vicon-thumb-screen)" opacity="0.95"/>
    <rect x="{{ ($screenLeft[0] + $screenRight[0]) / 2 - 6 }}" y="{{ ($screenLeft[1] + $screenRight[1]) / 2 - 31 }}"
          width="12" height="4" rx="2" fill="#0f172a"/>

    {{-- Meja memanjang ke arah layar (vertikal) --}}
    <polygon points="{{ $poly($tableTop, $tableLift - 3) }}" fill="#7a5230"/>
    <polygon points="{{ $poly($tableTop, $tableLift) }}" fill="#b08a5e" stroke="#7a5230" stroke-width="0.8"/>

    {{-- Kursi di sisi kiri dan kanan meja --}}
    @for ($i = 0; $i < $perSide; $i++)
        @php
            $v = $perSide > 1 ? 0.26 + ($i * 0.48 / ($perSide - 1)) : 0.5;
            $leftSeat = $p(0.36, $v);
            $rightSeat = $p(0.64, $v);
            $seatW = 0.035;
        @endphp

        {{-- Kursi kiri --}}
        <polygon points="{{ $poly([$p(0.36 - $seatW, $v - 0.03), $p(0.36 + $seatW, $v - 0.03), $p(0.36 + $seatW, $v + 0.03), $p(0.36 - $seatW, $v + 0.03)], 8) }}"
                 fill="#57534e"/>
        <line x1="{{ $leftSeat[0] - 7 }}" y1="{{ $leftSeat[1] - 8 }}" x2="{{ $leftSeat[0] - 7 }}" y2="{{ $leftSeat[1] - 17 }}"
              stroke="#44403c" stroke-width="2.4" stroke-linecap="round"/>

        {{-- Kursi kanan --}}
        <polygon points="{{ $poly([$p(0.64 - $seatW, $v - 0.03), $p(0.64 + $seatW, $v - 0.03), $p(0.64 + $seatW, $v + 0.03), $p(0.64 - $seatW, $v + 0.03)], 8) }}"
                 fill="#57534e"/>
        <line x1="{{ $rightSeat[0] + 6 }}" y1="{{ $rightSeat[1] - 8 }}" x2="{{ $rightSeat[0] + 6 }}" y2="{{ $rightSeat[1] - 17 }}"
              stroke="#44403c" stroke-width="2.4" stroke-linecap="round"/>
    @endfor

    {{-- Mikrofon meja --}}
    @if ($seats > 6)
        @foreach ([0.35, 0.65] as $v)
            @php($mic = $p(0.5, $v))
            <circle cx="{{ $mic[0] }}" cy="{{ $mic[1] - $tableLift - 2 }}" r="2.4" fill="#f59e0b"/>
        @endforeach
    @endif
</svg>
