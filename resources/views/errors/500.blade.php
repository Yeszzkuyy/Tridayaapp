{{-- Halaman error 500 — tampil saat server mengalami kendala tak terduga.
     Sengaja mandiri (tanpa @vite, session, database, atau route()) supaya tetap
     bisa dirender walau aplikasi sedang bermasalah. Latar mengikuti halaman
     login: aurora gelap + logo 3DY, bukan halaman putih bawaan server. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ __('Something went wrong') }} - {{ config('app.name', 'Tridaya App') }}</title>

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <style>
        :root {
            color-scheme: dark;
            --text: #ffffff;
            --muted: #a5aec6;
            --accent: #3b82f6;
            --field-border: #3a4260;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body { min-height: 100%; margin: 0; }

        body {
            min-height: 100dvh;
            overflow-x: hidden;
            color: var(--text);
            background: radial-gradient(120% 90% at 50% -10%, #081227 0%, #04060f 55%, #020309 100%);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            letter-spacing: -.02em;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        .bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; isolation: isolate; pointer-events: none; }

        .aurora-wrap {
            position: absolute;
            inset: -35% -25%;
            transform: rotate(-14deg);
            -webkit-mask: radial-gradient(ellipse at 85% 0%, #000 20%, transparent 90%);
            mask: radial-gradient(ellipse at 85% 0%, #000 20%, transparent 90%);
        }

        .aurora {
            position: absolute;
            top: 0;
            left: 0;
            width: 200%;
            height: 100%;
            filter: blur(22px) saturate(135%);
            opacity: .85;
            mix-blend-mode: screen;
            animation: aurora-slide 70s linear infinite;
            background: repeating-linear-gradient(90deg,
                transparent 0%,
                rgb(45 212 191 / .26) 1.5%,
                rgb(14 165 233 / .42) 3.5%,
                rgb(139 92 246 / .30) 5.5%,
                rgb(14 165 233 / .42) 7.5%,
                transparent 9.5%,
                transparent 12.5%);
        }

        .aurora-thin {
            filter: blur(10px) saturate(120%);
            opacity: .55;
            animation: aurora-slide-rev 95s linear infinite;
            background: repeating-linear-gradient(90deg,
                transparent 0%,
                transparent 5%,
                rgb(186 230 253 / .18) 6.25%,
                transparent 7.5%,
                transparent 12.5%);
        }

        @keyframes aurora-slide {
            from { transform: translate3d(0, 0, 0); }
            to { transform: translate3d(-50%, 0, 0); }
        }

        @keyframes aurora-slide-rev {
            from { transform: translate3d(-50%, 0, 0); }
            to { transform: translate3d(0, 0, 0); }
        }

        .grain {
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.24'/%3E%3C/svg%3E");
            mix-blend-mode: overlay;
            opacity: .5;
        }

        .stage {
            position: relative;
            z-index: 1;
            display: grid;
            min-height: 100dvh;
            padding: 24px;
            place-items: center;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 32px 28px;
            border: 1px solid rgb(58 66 96 / .9);
            border-radius: 20px;
            background: rgb(37 43 64 / .88);
            box-shadow: 0 28px 60px -30px rgb(0 0 0 / .7);
            text-align: center;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .logo {
            display: block;
            width: 64px;
            height: 64px;
            margin: 0 auto 18px;
            object-fit: contain;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            padding: 6px 12px;
            border: 1px solid rgb(251 191 36 / .35);
            border-radius: 999px;
            background: rgb(251 191 36 / .1);
            color: #fbbf24;
            font-size: 12px;
            font-weight: 600;
        }

        .badge i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

        h1 { margin: 0 0 10px; font-size: 24px; line-height: 1.25; font-weight: 700; letter-spacing: -.03em; }

        p { margin: 0 auto; max-width: 36ch; color: var(--muted); font-size: 15px; line-height: 1.6; }

        .actions { display: grid; gap: 10px; margin-top: 24px; }

        @media (min-width: 480px) {
            .actions { grid-template-columns: 1fr 1fr; }
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -.02em;
            text-decoration: none;
            cursor: pointer;
            transition: transform .15s ease, background-color .2s ease, border-color .2s ease;
        }

        .btn:active { transform: scale(.99); }

        .btn:focus-visible { outline: 2px solid #93c5fd; outline-offset: 2px; }

        .btn-primary { background: #2563eb; color: #fff; }

        .btn-primary:hover { background: #1d4ed8; }

        .btn-secondary { border-color: var(--field-border); background: transparent; color: var(--text); }

        .btn-secondary:hover { background: rgb(59 130 246 / .12); border-color: var(--accent); }

        @media (prefers-reduced-motion: reduce) {
            .aurora, .aurora-thin { animation: none; }
            .btn { transition: none; }
        }
    </style>
</head>
<body>
    <div class="bg" aria-hidden="true">
        <div class="aurora-wrap">
            <div class="aurora"></div>
            <div class="aurora aurora-thin"></div>
        </div>
        <div class="grain"></div>
    </div>

    <main class="stage">
        <section class="card" role="alert" aria-labelledby="error-title">
            <img class="logo" src="{{ asset('images/logo/Logo3dylight.png') }}" alt="3DY App"
                 width="256" height="256" decoding="async">

            <span class="badge"><i aria-hidden="true"></i>{{ __('Server error') }}</span>

            <h1 id="error-title">{{ __('Something went wrong') }}</h1>
            <p>{{ __('The page could not be loaded. Your data is safe. Please try again in a moment.') }}</p>

            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">
                    {{ __('Refresh') }}
                </button>
                <a class="btn btn-secondary" href="{{ url('/login') }}">{{ __('Back to Login') }}</a>
            </div>
        </section>
    </main>
</body>
</html>
