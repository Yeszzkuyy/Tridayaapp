@php
    $seats = max(2, min(20, (int) ($seats ?? 6)));
    $perSide = (int) ceil($seats / 2);
    $wall = $wallColor ?? '#15803d';

    // Proyeksi isometrik: u = lebar ruangan, v = panjang ruangan.
    $p = function (float $u, float $v): array {
        return [45 + 70 * $u + 55 * $v, 95 + 30 * $u - 26 * $v];
    };
    $pt = fn (array $point, float $lift = 0): string => number_format($point[0], 1, '.', '').','.number_format($point[1] - $lift, 1, '.', '');
    $poly = fn (array $points, float $lift = 0): string => implode(' ', array_map(fn ($point) => $pt($point, $lift), $points));
    $up = fn (array $point, float $by): array => [$point[0], $point[1] - $by];
    $quad = fn (array $a, array $b, array $c, array $d): string => $pt($a).' '.$pt($b).' '.$pt($c).' '.$pt($d);

    $floor = [$p(0, 0), $p(1, 0), $p(1, 1), $p(0, 1)];
    $screenLeft = $p(0.32, 1);
    $screenRight = $p(0.68, 1);
    $screenBaseY = ($screenLeft[1] + $screenRight[1]) / 2;
    $screenMidX = ($screenLeft[0] + $screenRight[0]) / 2;

    $tableU1 = 0.40;
    $tableU2 = 0.60;
    $tableV1 = 0.18;
    $tableV2 = 0.82;
    $tableLift = 16;
    $tableTop = [$p($tableU1, $tableV1), $p($tableU2, $tableV1), $p($tableU2, $tableV2), $p($tableU1, $tableV2)];
@endphp

<svg viewBox="30 34 160 110" class="vicon-thumb hidden h-full w-full" role="img" aria-hidden="true" focusable="false">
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

    {{-- Lantai, karpet, dinding potongan --}}
    <polygon points="{{ $poly($floor) }}" fill="url(#vicon-thumb-floor)" stroke="#a8a29e" stroke-width="0.7"/>
    <polygon points="{{ $poly([$p(0.22, 0.12), $p(0.78, 0.12), $p(0.78, 0.88), $p(0.22, 0.88)], 0.5) }}" fill="#e7e5e4" opacity="0.9"/>

    <polygon points="{{ $quad($p(0, 1), $p(1, 1), $up($p(1, 1), 40), $up($p(0, 1), 40)) }}" fill="{{ $wall }}"/>
    <polygon points="{{ $quad($p(0, 0), $p(0, 1), $up($p(0, 1), 40), $up($p(0, 0), 40)) }}" fill="{{ $wall }}" opacity="0.86"/>
    <line x1="{{ $p(0, 1)[0] }}" y1="{{ $p(0, 1)[1] }}" x2="{{ $p(1, 1)[0] }}" y2="{{ $p(1, 1)[1] }}" stroke="#0f172a" stroke-opacity="0.25" stroke-width="1"/>
    <line x1="{{ $p(0, 0)[0] }}" y1="{{ $p(0, 0)[1] }}" x2="{{ $p(0, 1)[0] }}" y2="{{ $p(0, 1)[1] }}" stroke="#0f172a" stroke-opacity="0.2" stroke-width="1"/>

    {{-- Layar + kamera di bawah layar --}}
    <polygon points="{{ $quad($up($screenLeft, 13), $up($screenRight, 13), $up($screenRight, 35), $up($screenLeft, 35)) }}"
             fill="#0f172a" stroke="#020617" stroke-width="0.7"/>
    <polygon points="{{ $quad($up($screenLeft, 15), $up($screenRight, 15), $up($screenRight, 33), $up($screenLeft, 33)) }}"
             fill="url(#vicon-thumb-screen)" opacity="0.95"/>
    <rect x="{{ $screenMidX - 13 }}" y="{{ $screenBaseY - 12 }}" width="26" height="5" rx="2.5" fill="#0f172a"/>
    <circle cx="{{ $screenMidX }}" cy="{{ $screenBaseY - 9.5 }}" r="1.6" fill="#38bdf8"/>
    <circle cx="{{ $screenMidX + 8 }}" cy="{{ $screenBaseY - 9.5 }}" r="0.8" fill="#22c55e"/>

    {{-- Meja dengan tebal dan empat kaki --}}
    <polygon points="{{ $poly($tableTop, $tableLift - 3) }}" fill="#6b4423"/>
    <polygon points="{{ $poly($tableTop, $tableLift) }}" fill="#b08a5e" stroke="#7a5230" stroke-width="0.7"/>
    @foreach ([[$tableU1, $tableV1], [$tableU2, $tableV1], [$tableU1, $tableV2], [$tableU2, $tableV2]] as $corner)
        @php
            $leg = $p($corner[0], $corner[1]);
        @endphp
        <line x1="{{ $leg[0] }}" y1="{{ $leg[1] - $tableLift + 3 }}" x2="{{ $leg[0] }}" y2="{{ $leg[1] }}"
              stroke="#5b3a1e" stroke-width="1.6"/>
    @endforeach

    {{-- Kursi di sisi kiri dan kanan, menghadap meja --}}
    @for ($i = 0; $i < $perSide; $i++)
        @php
            $v = $perSide > 1 ? 0.24 + ($i * 0.52 / ($perSide - 1)) : 0.5;
            $seatHalf = 0.035;
        @endphp

        @foreach ([[0.36, 0.33], [0.64, 0.67]] as [$seatU, $backU])
            @php
                $seatA = $up($p($seatU - $seatHalf, $v - 0.03), 8);
                $seatB = $up($p($seatU + $seatHalf, $v - 0.03), 8);
                $seatC = $up($p($seatU + $seatHalf, $v + 0.03), 8);
                $seatD = $up($p($seatU - $seatHalf, $v + 0.03), 8);
                $backA = $up($p($backU, $v - 0.03), 8);
                $backB = $up($p($backU, $v + 0.03), 8);
                $backC = $up($p($backU, $v + 0.03), 22);
                $backD = $up($p($backU, $v - 0.03), 22);
            @endphp
            <polygon points="{{ $quad($seatA, $seatB, $seatC, $seatD) }}" fill="#64748b" stroke="#475569" stroke-width="0.4"/>
            <polygon points="{{ $quad($backA, $backB, $backC, $backD) }}" fill="#334155"/>
            <line x1="{{ $seatA[0] }}" y1="{{ $seatA[1] }}" x2="{{ $seatA[0] }}" y2="{{ $seatA[1] + 8 }}" stroke="#334155" stroke-width="0.9"/>
            <line x1="{{ $seatB[0] }}" y1="{{ $seatB[1] }}" x2="{{ $seatB[0] }}" y2="{{ $seatB[1] + 8 }}" stroke="#334155" stroke-width="0.9"/>
        @endforeach
    @endfor

    {{-- Mikrofon meja --}}
    @if ($seats > 6)
        @foreach ([0.34, 0.5, 0.66] as $v)
            @php
                $mic = $p(0.5, $v);
            @endphp
            <circle cx="{{ $mic[0] }}" cy="{{ $mic[1] - $tableLift - 2 }}" r="2.1" fill="#f59e0b"/>
        @endforeach
    @endif
</svg>
