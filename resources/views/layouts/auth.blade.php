{{-- Layout bersama semua halaman auth (login, lupa/reset password, verifikasi, pending). --}}
@php
    $formErrors = collect($errors->getBag('default')->getMessages())
        ->map(fn ($messages) => is_array($messages) ? ($messages[0] ?? null) : $messages)
        ->filter()
        ->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google-site-verification" content="oGvxPPGpt9_UBNwgI1WD8_09SgQYH5xjE97G7Ltbvec">
    <meta name="validation-required" content="{{ __(':label is required.') }}">
    <meta name="validation-summary" content="{{ __('Please complete the required fields: :fields') }}">
    <meta name="validation-fix" content="{{ __('Please fix the highlighted fields: :fields') }}">
    <meta name="validation-more" content="{{ __('and :count more') }}">
    <script>window.__formErrors = @json($formErrors);</script>
    <title>@yield('title', __('Sign in')) - {{ config('app.name', 'Tridaya App') }}</title>

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/Logo3dydark.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

    <script>
        // Halaman auth selalu tampil gelap di semua mode.
        document.documentElement.classList.add('dark');
    </script>

    @include('layouts.partials.workspace-frame-guard')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }

        :root {
            box-sizing: border-box;
            color-scheme: light dark;
            --accent: #2563eb;
            --accent-soft: rgb(37 99 235 / .12);
            --base: #000;
            --shell: #ffffff;
            --shell-border: rgb(59 130 246 / .4);
            --field: #f8fafc;
            --field-border: #cbd5e1;
            --text: #0f172a;
            --muted: #5b6b84;
            --placeholder: #8a94a8;
            --danger: #dc2626;
            --warn: #b45309;
            --success: #15803d;
        }

        .dark {
            --accent: #3b82f6;
            --accent-soft: rgb(59 130 246 / .2);
            --base: #000;
            --shell: #252b40;
            --shell-border: rgb(34 211 238 / .45);
            --field: #1e2438;
            --field-border: #3a4260;
            --text: #fff;
            --muted: #a5aec6;
            --placeholder: #626c90;
            --danger: #fb7185;
            --warn: #fbbf24;
            --success: #34d399;
        }

        *, *::before, *::after { box-sizing: inherit; }
        html, body { height: 100%; margin: 0; }

        body {
            overflow: hidden;
            color: var(--text);
            background: var(--base);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            letter-spacing: -.02em;
            word-spacing: .12em;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        /* ===== Aurora field (gaya Aceternity, versi CSS ringan) ===== */
        .bg {
            position: fixed; inset: 0; z-index: 0; overflow: hidden;
            isolation: isolate;
            background: radial-gradient(120% 90% at 50% -10%, #081227 0%, #04060f 55%, #020309 100%);
        }
        /* Pembungkus yang memiringkan pita; pita di dalamnya tegak supaya loop mulus */
        .aurora-wrap {
            position: absolute;
            inset: -35% -25%;
            pointer-events: none;
            transform: rotate(-14deg);
            -webkit-mask: radial-gradient(ellipse at 85% 0%, #000 20%, transparent 90%);
            mask: radial-gradient(ellipse at 85% 0%, #000 20%, transparent 90%);
        }
        .aurora {
            position: absolute;
            top: 0; left: 0;
            width: 200%; height: 100%;
            pointer-events: none;
            filter: blur(22px) saturate(135%);
            opacity: .85;
            mix-blend-mode: screen;
            transform: translate3d(0, 0, 0);
            will-change: transform;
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
            position: absolute; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.24'/%3E%3C/svg%3E");
            mix-blend-mode: overlay;
            opacity: .6;
            pointer-events: none;
        }
        .bg::after {
            content: "";
            position: absolute; inset: 0;
            background: radial-gradient(circle at 50% 45%, transparent 58%, rgb(2 4 10 / .45) 100%);
            pointer-events: none;
        }

        /* ===== Card ===== */
        .stage { position: relative; z-index: 1; display: grid; max-height: 100dvh; min-height: 100dvh; padding: 20px; overflow-y: auto; place-items: center; }
        .shell {
            position: relative;
            display: grid;
            width: min(1034px, 100%);
            padding: 28px;
            zoom: .85;
            border: 1px solid var(--shell-border);
            border-radius: 36px;
            grid-template-columns: 489px 1fr;
            gap: 0;
            color: #fff;
            background: var(--shell);
            box-shadow: 0 40px 90px -30px rgb(0 0 0 / .35), 0 0 60px -22px rgb(34 211 238 / .3);
            animation: rise .9s cubic-bezier(.2, .8, .2, 1) both;
        }
        .dark .shell { box-shadow: 0 40px 90px -30px rgb(0 0 0 / .7), 0 0 60px -22px rgb(34 211 238 / .35); }
        @keyframes rise { from { opacity: 0; transform: translate3d(0, 30px, 0); } }

        @property --a { syntax: "<angle>"; inherits: true; initial-value: 0deg; }
        .shell::before {
            content: "";
            position: absolute;
            inset: -1px;
            padding: 2px;
            border-radius: inherit;
            background: conic-gradient(from var(--a), transparent 0 58%, rgb(34 211 238 / .95) 78%, #3b82f6 90%, transparent 100%);
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            animation: sweep 7s linear infinite;
        }
        @keyframes sweep { to { --a: 360deg; } }
        .sp { position: absolute; width: var(--s, 22px); height: var(--s, 22px); color: #7dd3fc; filter: drop-shadow(0 0 8px currentColor); pointer-events: none; animation: twinkle var(--t, 3.2s) ease-in-out infinite; animation-delay: var(--dl, 0s); }
        .sp svg { display: block; width: 100%; height: 100%; fill: currentColor; }
        @keyframes twinkle { 0%, 100% { opacity: .15; transform: scale(.5) rotate(0); } 50% { opacity: 1; transform: scale(1) rotate(45deg); } }
        .sp.a { top: 70px; left: -14px; }
        .sp.b { top: -12px; right: -12px; --s: 28px; --dl: .8s; color: #a5b4fc; }
        .sp.d { bottom: -14px; left: 60px; --s: 24px; --dl: 2.2s; color: #5eead4; }

        /* ===== Brand panel ===== */
        .brand {
            position: relative;
            display: flex;
            min-height: 560px;
            flex-direction: column;
            overflow: hidden;
            padding: 50px 49px 0;
            border: 1px solid rgb(255 255 255 / .18);
            border-radius: 24px;
            background: linear-gradient(180deg, #2562ea, #1d4ed7);
            box-shadow: inset 0 1px 0 rgb(255 255 255 / .12);
        }
        .orn, .orn2 { position: absolute; inset: 0; overflow: hidden; border-radius: inherit; pointer-events: none; }
        .orn { z-index: 0; }
        .orn2 { z-index: 2; }
        .lockup, .brand h2, .art { position: relative; z-index: 1; }
        .dotgrid {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 190px;
            height: 150px;
            opacity: .5;
            background: radial-gradient(circle, rgb(255 255 255 / .65) 1.3px, transparent 1.8px) 0 0 / 16px 16px;
            -webkit-mask: radial-gradient(circle at 100% 0, #000 10%, transparent 72%);
            mask: radial-gradient(circle at 100% 0, #000 10%, transparent 72%);
        }
        .rings { position: absolute; bottom: -90px; left: -90px; width: 300px; height: 300px; }
        .rings i { position: absolute; inset: 0; border: 1.5px solid rgb(255 255 255 / .2); border-radius: 50%; animation: ping 6s ease-out infinite; }
        .rings i:nth-child(2) { animation-delay: 2s; }
        .rings i:nth-child(3) { animation-delay: 4s; }
        @keyframes ping { from { opacity: .9; transform: scale(.35); } to { opacity: 0; transform: scale(1.5); } }
        .pt { position: absolute; bottom: -12px; left: var(--x); width: var(--z, 6px); height: var(--z, 6px); border-radius: 50%; background: rgb(255 255 255 / .55); box-shadow: 0 0 10px rgb(255 255 255 / .6); animation: rise2 var(--u, 9s) linear infinite; animation-delay: var(--dl, 0s); }
        @keyframes rise2 { 0% { opacity: 0; transform: translate3d(0, 0, 0); } 10% { opacity: 1; } 90% { opacity: .8; } 100% { opacity: 0; transform: translate3d(var(--dx, 20px), -690px, 0); } }
        .plus { position: absolute; width: 14px; height: 14px; opacity: .55; animation: plusf 8s ease-in-out infinite alternate; }
        .plus::before, .plus::after { content: ""; position: absolute; border-radius: 2px; background: #fff; }
        .plus::before { top: 0; left: 6px; width: 2px; height: 14px; }
        .plus::after { top: 6px; left: 0; width: 14px; height: 2px; }
        @keyframes plusf { to { transform: translate3d(8px, -14px, 0) rotate(90deg); } }
        .shine { position: absolute; top: -20%; bottom: -20%; left: -50%; width: 34%; background: linear-gradient(100deg, transparent, rgb(255 255 255 / .16), transparent); transform: translateX(0) skewX(-18deg); animation: shn 7s ease-in-out 1.6s infinite; }
        @keyframes shn { 0% { transform: translateX(0) skewX(-18deg); } 35%, 100% { transform: translateX(560%) skewX(-18deg); } }

        .lockup { display: inline-flex; align-items: center; }
        .lockup-img { display: block; width: auto; height: 52px; padding: 5px; border-radius: 10px; background: #fff; }
        .lockup i { width: 1px; height: 50px; margin: 0 14px; background: rgb(255 255 255 / .28); }
        .lockup b { color: #e8f0ff; font-size: 21px; font-weight: 600; letter-spacing: -.03em; }
        .brand h2 { margin: 32px 0 0; font-size: 37px; font-weight: 700; letter-spacing: -.04em; line-height: 1.1; text-wrap: balance; }
        .art { display: block; width: calc(100% + 98px); max-width: none; height: auto; margin: auto -49px 0; filter: drop-shadow(0 18px 32px rgb(2 6 23 / .35)); align-self: center; }

        /* ===== Form panel ===== */
        .panel { display: flex; max-width: 440px; flex-direction: column; justify-content: center; padding: 56px 22px 20px 56px; color: var(--text); }
        .panel .field, .panel .row, .panel .btn, .panel .status, .panel .foot {
            animation: in .7s cubic-bezier(.2, .8, .2, 1) both;
            animation-delay: calc(.35s + var(--i, 0) * .07s);
        }
        @keyframes in { from { opacity: 0; transform: translate3d(0, 14px, 0); } }
        .panel h1, .panel .sub { animation: none; }
        .panel h1 { margin: 0; font-size: 46px; font-weight: 700; letter-spacing: -.05em; line-height: 1.1; }
        @media (min-width: 861px) {
            .panel h1.compact { font-size: 40px; line-height: 1.15; }
        }
        .sub { margin: 12px 0 38px; color: var(--muted); font-size: 18px; letter-spacing: -.03em; }

        .status { margin: 0 0 1.1rem; padding: .8rem .9rem; border: 1px solid rgb(22 163 74 / .35); border-radius: .55rem; color: var(--success); background: rgb(22 163 74 / .1); font-size: .85rem; line-height: 1.5; }

        .field { margin-bottom: 26px; }
        label.t { display: block; margin-bottom: 12px; font-size: 15px; font-weight: 700; letter-spacing: -.03em; }
        .box { position: relative; border: 1px solid var(--field-border); border-radius: 10px; background: var(--field); transition: border-color .25s, box-shadow .25s; }

        /* Dua sinar glow saling mengejar di tepi kotak saat fokus */
        .box::before,
        .box::after {
            content: "";
            position: absolute;
            inset: 0;
            padding: 1px;
            border-radius: inherit;
            background: conic-gradient(from var(--a),
                transparent 0%,
                rgb(125 211 252 / .04) 1.5%,
                rgb(125 211 252 / .18) 4%,
                rgb(125 211 252 / .55) 6.5%,
                rgb(125 211 252 / .85) 7.5%,
                rgb(125 211 252 / .28) 9%,
                transparent 11.5%,
                transparent 50%,
                rgb(125 211 252 / .04) 51.5%,
                rgb(125 211 252 / .18) 54%,
                rgb(125 211 252 / .55) 56.5%,
                rgb(125 211 252 / .85) 57.5%,
                rgb(125 211 252 / .28) 59%,
                transparent 61.5%,
                transparent 100%);
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            mask-composite: exclude;
            opacity: 0;
            pointer-events: none;
            transition: opacity .35s ease;
        }
        /* Pendaran lembut di luar tepi kotak */
        .box::before { inset: -3px; padding: 3px; border-radius: 13px; filter: blur(3px); }

        .box:focus-within:not(.bad):not(:has(.form-validation-invalid)) {
            border-color: transparent;
            box-shadow: 0 0 0 4px rgb(56 189 248 / .14), 0 0 22px -8px rgb(125 211 252 / .5);
            animation: borderflow 4s linear infinite;
        }
        .box:focus-within:not(.bad):not(:has(.form-validation-invalid))::after { opacity: 1; }
        .box:focus-within:not(.bad):not(:has(.form-validation-invalid))::before { opacity: .85; }
        @keyframes borderflow { to { --a: 360deg; } }
        .box.bad, .box:has(.form-validation-invalid) { border-color: var(--danger); animation: shake .4s; }
        @keyframes shake { 20% { transform: translateX(-6px); } 45% { transform: translateX(5px); } 70% { transform: translateX(-3px); } }
        .box input,
        input[type="email"], input[type="password"], input[type="text"] {
            width: 100%;
            height: 60px;
            padding: 0 56px 0 18px;
            border: 0 !important;
            border-radius: 10px;
            outline: none !important;
            box-shadow: none !important;
            --tw-ring-shadow: 0 0 #0000 !important;
            --tw-ring-offset-shadow: 0 0 #0000 !important;
            color: var(--text);
            background: transparent;
            font: inherit;
            font-size: 17px;
            letter-spacing: -.02em;
        }
        .box input:focus,
        input[type="email"]:focus, input[type="password"]:focus, input[type="text"]:focus {
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
        }
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none;
        }
        input::placeholder { color: var(--placeholder); }
        input:-webkit-autofill, input:-webkit-autofill:hover, input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--text);
            caret-color: var(--text);
            -webkit-box-shadow: 0 0 0 1000px var(--field) inset !important;
            box-shadow: 0 0 0 1000px var(--field) inset !important;
            transition: background-color 9999s ease-in-out 0s;
        }
        .eye { position: absolute; top: 10px; right: 10px; display: grid; width: 40px; height: 40px; border: 0; border-radius: 8px; color: var(--muted); background: transparent; cursor: pointer; place-items: center; transition: background .2s, color .2s; }
        .eye:hover { color: var(--text); background: var(--accent-soft); }
        .eye svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
        .msg { margin: .45rem 0 0; padding: 0; color: var(--danger); font-size: 13px; line-height: 1.45; list-style: none; }
        .caps { margin: .45rem 0 0; color: var(--warn); font-size: 13px; line-height: 1.45; }

        .row { display: flex; align-items: center; justify-content: space-between; margin: 0 0 24px; font-size: 15px; }
        .chk { display: flex; align-items: center; gap: 10px; color: var(--text); cursor: pointer; user-select: none; }
        .chk input { position: absolute; opacity: 0; }
        .cb { display: grid; width: 18px; height: 18px; border: 1.5px solid var(--field-border); border-radius: 5px; background: var(--field); place-items: center; transition: background .2s, border-color .2s, transform .2s; }
        .cb svg { width: 12px; height: 12px; fill: none; stroke: #fff; stroke-width: 3; stroke-dasharray: 20; stroke-dashoffset: 20; transition: stroke-dashoffset .25s .05s; }
        .chk input:checked + .cb { border-color: var(--accent); background: var(--accent); transform: scale(1.08); }
        .chk input:checked + .cb svg { stroke-dashoffset: 0; }
        .chk input:focus-visible + .cb { outline: 2px solid var(--accent); outline-offset: 2px; }
        a.login-link { position: relative; color: var(--accent); font-weight: 600; text-decoration: none; }
        a.login-link::after { content: ""; position: absolute; right: 0; bottom: -2px; left: 0; height: 1.5px; background: currentColor; transform: scaleX(0); transform-origin: left; transition: transform .3s; }
        a.login-link:hover::after, a.login-link:focus-visible::after { transform: scaleX(1); }
        a:focus-visible, button:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 6px; }

        .btn {
            position: relative;
            width: 100%;
            height: 62px;
            overflow: hidden;
            border: 0;
            border-radius: 8px;
            color: #fff;
            background: var(--accent);
            cursor: pointer;
            font: inherit;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -.03em;
            word-spacing: .18em;
            transition: transform .2s, box-shadow .3s, background .3s;
        }
        .btn::before { content: ""; position: absolute; top: 0; bottom: 0; left: -80%; width: 60%; background: linear-gradient(100deg, transparent, rgb(255 255 255 / .28), transparent); transform: skewX(-20deg); transition: left .7s; }
        .btn:hover:not(:disabled) { box-shadow: 0 14px 28px -12px var(--accent-soft); transform: translateY(-1px); }
        .btn:hover:not(:disabled)::before { left: 130%; }
        .btn:active:not(:disabled) { transform: scale(.99); }
        .btn:disabled { cursor: not-allowed; opacity: .85; }
        .btn .lab, .btn .spn { position: absolute; inset: 0; display: grid; transition: transform .35s cubic-bezier(.2, .8, .2, 1), opacity .25s; place-items: center; }
        .btn .spn { opacity: 0; transform: translateY(100%); }
        .btn .spn i { width: 22px; height: 22px; border: 3px solid rgb(255 255 255 / .35); border-top-color: #fff; border-radius: 50%; animation: sp .7s linear infinite; }
        @keyframes sp { to { transform: rotate(360deg); } }
        .btn.loading .lab { opacity: 0; transform: translateY(-100%); }
        .btn.loading .spn { opacity: 1; transform: none; }
        .foot { margin: 26px 0 0; color: var(--muted); font-size: 15px; text-align: center; }

        /* Pause semua animasi saat tab tidak aktif (hemat CPU/baterai) */
        .anim-paused *, .anim-paused *::before, .anim-paused *::after { animation-play-state: paused !important; }

        /* ===== Text reveal on load ===== */
        .w { display: inline-block; white-space: nowrap; }
        .c { display: inline-block; opacity: 0; transform-origin: 50% 100%; animation: chr .85s cubic-bezier(.2, .9, .2, 1) forwards, glint 1.1s ease forwards; animation-delay: var(--d), var(--g); }
        @keyframes chr { from { opacity: 0; transform: translateY(.55em) rotateX(-80deg) scale(.9); filter: blur(10px); } to { opacity: 1; transform: none; filter: blur(0); } }
        @keyframes glint { 0%, 100% { color: inherit; text-shadow: none; } 45% { color: #9fd6ff; text-shadow: 0 0 18px rgb(96 180 255 / .85), 0 0 40px rgb(59 130 246 / .6); } }
        .wd { display: inline-block; opacity: 0; animation: wrd .9s cubic-bezier(.2, .9, .2, 1) forwards; animation-delay: var(--d); }
        @keyframes wrd { from { opacity: 0; transform: translateX(-22px); letter-spacing: .08em; filter: blur(9px); } to { opacity: 1; transform: none; filter: blur(0); } }
        .tw { opacity: 0; animation: tw .01s forwards; animation-delay: var(--d); }
        @keyframes tw { to { opacity: 1; } }
        .sub.typing::after { content: ""; display: inline-block; width: 2px; height: 1em; margin-left: 3px; background: #60a5fa; vertical-align: -.12em; animation: blink .6s steps(1) infinite; }
        @keyframes blink { 50% { opacity: 0; } }

        .divider {
            display: flex;
            align-items: center;
            margin: 22px 0 16px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 500;
        }
        .divider::before, .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--field-border);
            opacity: .6;
        }
        .divider span {
            padding: 0 14px;
            letter-spacing: -.01em;
        }
        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            height: 54px;
            border: 1px solid var(--field-border);
            border-radius: 8px;
            background: var(--field);
            color: var(--text);
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            letter-spacing: -.02em;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: background .2s, border-color .2s, transform .2s, box-shadow .2s;
        }
        .btn-google::before {
            content: "";
            position: absolute;
            top: 0; bottom: 0; left: -80%;
            width: 60%;
            background: linear-gradient(100deg, transparent, rgb(255 255 255 / .15), transparent);
            transform: skewX(-20deg);
            transition: left .7s;
        }
        .btn-google:hover {
            background: rgb(255 255 255 / .06);
            border-color: rgba(66, 133, 244, .7);
            box-shadow: 0 8px 24px -8px rgba(66, 133, 244, .4);
            transform: translateY(-1px);
        }
        .btn-google:hover::before {
            left: 130%;
        }
        .btn-google:active {
            transform: scale(.99);
        }
        .google-svg {
            flex-shrink: 0;
        }

        @media (max-width: 1023px) {
            .panel { padding: 40px 24px 20px 36px; }
            .brand { padding: 36px 32px 0; }
            .art { width: calc(100% + 64px); margin: auto -32px 0; }
        }

        @media (max-width: 860px) {
            body { overflow: auto; }
            .aurora { filter: blur(16px) saturate(115%); }
            /* Aurora hanya di area atas; area form dibuat bersih */
            .aurora-wrap {
                -webkit-mask: linear-gradient(180deg, #000 0%, #000 30%, transparent 52%);
                mask: linear-gradient(180deg, #000 0%, #000 30%, transparent 52%);
            }
            .stage { display: block; max-height: none; min-height: 100dvh; padding: 0; }

            /* Kartu dibuang: biru jadi header penuh, form di latar gelap */
            .shell {
                display: block;
                width: 100%;
                padding: 0;
                border: 0;
                border-radius: 0;
                background: transparent;
                box-shadow: none;
                zoom: 1;
                animation: none;
            }
            .shell::before, .sp { display: none; }

            .brand {
                min-height: 0;
                padding: calc(18px + env(safe-area-inset-top, 0px)) 20px 0;
                border: 0;
                border-radius: 0 0 50% 50% / 0 0 34px 34px;
                box-shadow: inset 0 -1px 0 rgb(125 211 252 / .25),
                            0 26px 42px -30px rgb(56 189 248 / .6);
                transition: padding .3s var(--morph), margin .3s var(--morph),
                            border-radius .3s var(--morph), box-shadow .3s var(--morph);
            }
            .lockup-img { height: 38px; }
            .lockup i { height: 34px; margin: 0 12px; }
            .lockup b { font-size: 16px; }
            .brand h2 {
                margin-top: .8rem;
                font-size: 18px;
                max-height: 100px;
                overflow: hidden;
                transform-origin: left bottom;
                transition: max-height .3s var(--morph), opacity .25s ease,
                            margin .3s var(--morph), transform .3s var(--morph);
            }
            .art-wrap {
                display: block;
                max-height: 260px;
                overflow: hidden;
                transform-origin: 50% 100%;
                transition: max-height .3s var(--morph), opacity .25s ease,
                            transform .3s var(--morph);
            }
            .art { width: min(100%, 12rem); height: auto; margin: .6rem auto 0; }

            /* Hero mengecil dan "terserap" ke panel biru saat form dipakai */
            .shell:has(.panel :focus) .brand { padding-bottom: 10px; }
            .shell:has(.panel :focus) .brand h2,
            .shell:has(.panel :focus) .art-wrap {
                max-height: 0;
                opacity: 0;
                margin-top: 0;
                transform: scale(.86) translateY(-8px);
            }

            .panel {
                max-width: 440px;
                margin: 0 auto;
                padding: 24px 20px calc(26px + env(safe-area-inset-bottom, 0px));
            }
            .panel h1 { font-size: 27px; letter-spacing: -.02em; word-spacing: .12em; }
            .sub { margin: 6px 0 18px; font-size: 14px; word-spacing: .12em; }

            .field { margin-bottom: 16px; }
            label.t { margin-bottom: 8px; font-size: 14px; font-weight: 500; }
            .box input,
            input[type="email"], input[type="password"], input[type="text"] {
                height: 48px;
                padding: 0 48px 0 15px;
                font-size: 16px;
            }
            .eye { top: 2px; right: 2px; width: 44px; height: 44px; }
            .box:focus-within:not(.bad):not(:has(.form-validation-invalid)) {
                box-shadow: 0 0 0 2px rgb(56 189 248 / .1), 0 0 14px -10px rgb(125 211 252 / .35);
            }
            .box::before { inset: -2px; padding: 2px; border-radius: 12px; filter: blur(2px); }
            .box:focus-within:not(.bad):not(:has(.form-validation-invalid))::before { opacity: .45; }
            .row { margin-bottom: 16px; font-size: 14px; }
            .chk { padding: 12px 0; margin: -12px 0; }
            a.login-link { display: inline-block; padding: 12px 0; margin: -12px 0; }
            a.login-link::after { bottom: 10px; }
            .btn { height: 48px; font-size: 16px; }
            .divider { margin: 16px 0 12px; word-spacing: .1em; }
            .btn-google { height: 48px; font-size: 14px; }
            .plus { display: none; }
        }


        /* Layar pendek: ilustrasi disembunyikan supaya form cepat terlihat */
        @media (max-width: 860px) and (max-height: 720px) {
            .art { display: none; }
            .brand { padding-bottom: 26px; border-radius: 0 0 50% 50% / 0 0 26px 26px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; animation-delay: 0s !important; }
            .aurora { animation: none !important; }
        }
    
        /* ===== Tambahan untuk halaman auth lain ===== */
        .lead { margin: 0 0 22px; color: var(--muted); font-size: 15px; line-height: 1.6; }
        .actions { display: flex; gap: 12px; flex-wrap: wrap; }
        .actions > form, .actions > a { flex: 1 1 170px; }
        .actions-col { flex-direction: column; }
        .actions-col > form, .actions-col > a { flex: 0 0 auto; width: 100%; }
        a.btn { display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .btn-ghost {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; height: 62px; padding: 0 18px;
            border: 1px solid var(--field-border); border-radius: 8px;
            background: transparent; color: var(--muted);
            font: inherit; font-size: 16px; font-weight: 600; letter-spacing: -.02em;
            cursor: pointer; transition: background .2s, color .2s, border-color .2s;
        }
        .btn-ghost:hover { color: var(--text); background: var(--accent-soft); border-color: var(--accent); }
        .btn-ghost:active { transform: scale(.99); }
        .foot-link { margin: 20px 0 0; text-align: center; font-size: 14px; }
        .legal-note {
            margin: 18px 0 0;
            text-align: center;
            font-size: 12px;
            line-height: 1.65;
            color: var(--muted);
        }
        .legal-note a {
            color: var(--text);
            text-decoration: underline;
            text-decoration-color: rgb(148 163 184 / .55);
            text-underline-offset: 3px;
            transition: color .2s, text-decoration-color .2s;
        }
        .legal-note a:hover {
            color: var(--accent);
            text-decoration-color: var(--accent);
        }
        .pending-name { margin: 0 0 4px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
        .pending-email { margin: 0 0 16px; color: var(--muted); font-size: 14px; }
        .pending-avatar, .pending-initial {
            display: grid; place-items: center; width: 80px; height: 80px;
            margin: 0 auto 16px; border-radius: 50%;
            border: 2px solid var(--field-border); background: var(--field);
            font-size: 28px; font-weight: 700; color: var(--text); object-fit: cover;
        }
        .badge-wait {
            display: inline-flex; align-items: center; gap: 8px;
            margin: 0 auto 18px; padding: 6px 12px;
            border: 1px solid rgb(251 191 36 / .35); border-radius: 999px;
            background: rgb(251 191 36 / .1); color: var(--warn);
            font-size: 12px; font-weight: 600;
        }
        .badge-wait i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .pending-wrap { text-align: center; }
        .pending-name-form { max-width: 380px; margin: 0 auto 20px; text-align: left; }
        .pending-hint { margin: 8px 0 0; color: var(--muted); font-size: 13px; line-height: 1.5; }

        /* ===== Panel biru mengecil jadi pil (HP) ===== */
        .orn, .orn2 { transition: opacity .6s ease; }
        .pill-deco {
            position: absolute; inset: 0; z-index: 2;
            overflow: hidden; border-radius: inherit;
            opacity: 0; pointer-events: none;
            transition: opacity .8s ease .45s;
        }
        .pill-deco::before {
            content: ""; position: absolute; inset: 0;
            background-image: radial-gradient(rgb(255 255 255 / .55) 1px, transparent 1.6px);
            background-size: 12px 12px;
            -webkit-mask: radial-gradient(70% 130% at 82% 35%, #000 12%, transparent 78%);
            mask: radial-gradient(70% 130% at 82% 35%, #000 12%, transparent 78%);
            opacity: .45;
        }
        .pill-ring {
            position: absolute; right: -46px; top: -72px;
            width: 190px; height: 190px; border-radius: 50%;
            border: 1px solid rgb(255 255 255 / .18);
        }
        .pill-shine {
            position: absolute; top: -60%; bottom: -60%; left: 0; width: 22%;
            background: linear-gradient(100deg, transparent, rgb(255 255 255 / .2), transparent);
            transform: translateX(-130%) skewX(-18deg);
            animation: pill-shine 7s ease-in-out 1.4s infinite;
        }
        @keyframes pill-shine {
            0% { transform: translateX(-130%) skewX(-18deg); }
            30%, 100% { transform: translateX(460%) skewX(-18deg); }
        }
        .pill-spark {
            position: absolute; width: 5px; height: 5px; border-radius: 50%;
            background: #cfefff; box-shadow: 0 0 10px #7dd3fc;
            opacity: 0; animation: twinkle 3.6s ease-in-out infinite;
        }
        .pill-spark.a { left: 18%; top: 22%; }
        .pill-spark.b { left: 58%; top: 66%; animation-delay: 1.6s; }

        @media (max-width: 860px) {
            .shell:has(.panel :focus) .brand {
                margin: 10px 16px 0;
                padding-bottom: 10px;
                border-radius: 18px;
                box-shadow: 0 18px 34px -20px rgb(37 99 235 / .9),
                            inset 0 1px 0 rgb(255 255 255 / .18);
            }
            .shell:has(.panel :focus) .orn,
            .shell:has(.panel :focus) .orn2 { opacity: 0; }
            .shell:has(.panel :focus) .pill-deco { opacity: 1; }
            .panel .lead { font-size: 14px; }
            .btn-ghost { height: 48px; font-size: 15px; }
        }

        /* ===== Versi ringan untuk HP: animasi komposit, tanpa blur/blend ===== */
        @media (max-width: 860px) {
            /* Aurora: gradient lembut tanpa filter/blend, gerak transform tipis */
            .aurora {
                filter: none;
                mix-blend-mode: normal;
                opacity: .9;
                background:
                    radial-gradient(70% 55% at 78% -8%, rgb(56 189 248 / .30), transparent 70%),
                    radial-gradient(55% 45% at 12% 2%, rgb(45 212 191 / .20), transparent 72%),
                    radial-gradient(45% 40% at 55% 30%, rgb(129 140 248 / .14), transparent 75%);
                animation: sky 70s ease-in-out infinite alternate;
            }
            .aurora-thin { display: none; }

            /* Hiasan statis: hemat animasi */
            .rings i, .pt, .plus, .shine { animation: none; }
            .sp { filter: none; }
            .art { filter: none; }

            /* Tepi field: satu lapisan berputar (komposit), bukan repaint */
            .box::before, .box::after { display: none; }
            .box:focus-within:not(.bad):not(:has(.form-validation-invalid)) { animation: none; }
            .box-ring {
                position: absolute; inset: 0; border-radius: inherit;
                padding: 1.5px; pointer-events: none; opacity: 0;
                overflow: hidden;
                -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
                -webkit-mask-composite: xor;
                mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
                mask-composite: exclude;
                transition: opacity .2s ease;
            }
            .box:focus-within:not(.bad):not(:has(.form-validation-invalid)) .box-ring { opacity: 1; }
            .box-ring::before {
                content: ""; position: absolute; left: 50%; top: 50%;
                width: 170%; aspect-ratio: 1;
                transform: translate(-50%, -50%);
                background: conic-gradient(from 0deg,
                    transparent 0%,
                    rgb(125 211 252 / .05) 3%,
                    rgb(125 211 252 / .35) 6%,
                    rgb(125 211 252 / .85) 7.5%,
                    rgb(125 211 252 / .30) 9%,
                    transparent 12%,
                    transparent 50%,
                    rgb(125 211 252 / .05) 53%,
                    rgb(125 211 252 / .35) 56%,
                    rgb(125 211 252 / .85) 57.5%,
                    rgb(125 211 252 / .30) 59%,
                    transparent 62%,
                    transparent 100%);
                animation: ring-spin 4s linear infinite;
            }
            @keyframes ring-spin {
                to { transform: translate(-50%, -50%) rotate(360deg); }
            }

            /* Dekorasi pil muncul lebih cepat mengikuti morph 300ms */
            .pill-deco { transition-duration: .5s; transition-delay: .1s; }
        }
</style>
    @stack('styles')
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
        <section class="shell">
            <span class="sp a"><svg viewBox="0 0 24 24"><path d="M12 0c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z"/></svg></span><span class="sp b"><svg viewBox="0 0 24 24"><path d="M12 0c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z"/></svg></span><span class="sp d"><svg viewBox="0 0 24 24"><path d="M12 0c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z"/></svg></span>

            <aside class="brand" aria-labelledby="visual-title">
                <div class="orn" aria-hidden="true"><span class="dotgrid"></span><span class="rings"><i></i><i></i><i></i></span>
                    <span class="pt" style="--x:12%;--u:9s;--dx:18px"></span><span class="pt" style="--x:28%;--u:12s;--dl:-4s;--z:4px;--dx:-14px"></span><span class="pt" style="--x:47%;--u:10s;--dl:-7s;--z:8px;--dx:22px"></span><span class="pt" style="--x:66%;--u:13s;--dl:-2s;--z:5px;--dx:-20px"></span><span class="pt" style="--x:84%;--u:8s;--dl:-5s;--z:6px;--dx:12px"></span>
                    <span class="plus" style="left:58%;top:34%"></span><span class="plus" style="left:12%;top:52%;animation-delay:-3s"></span><span class="plus" style="left:88%;top:46%;animation-delay:-5s"></span></div>
                <div class="orn2" aria-hidden="true"><span class="shine"></span></div>
                <span class="pill-deco" aria-hidden="true">
                    <i class="pill-ring"></i>
                    <i class="pill-shine"></i>
                    <i class="pill-spark a"></i>
                    <i class="pill-spark b"></i>
                </span>
                <div class="lockup">
                    <picture>
                        <source srcset="{{ asset('images/logo/Logo3dylight-256.webp') }}" type="image/webp">
                        <img class="lockup-img" src="{{ asset('images/logo/Logo3dylight.png') }}" alt="3DY Group" width="2160" height="2160">
                    </picture>
                    <i aria-hidden="true"></i><b>3DY App</b>
                </div>
                <h2 id="visual-title">{{ __('Connecting people, projects, and operations.') }}</h2>
                <picture class="art-wrap">
                    <source srcset="{{ asset('images/Login-Page/finaldesign-cut.webp') }}" type="image/webp">
                    <img
                        class="art"
                        src="{{ asset('images/Login-Page/finaldesign-cut.png') }}"
                        alt=""
                        aria-hidden="true"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                        width="1024"
                        height="1024"
                    >
                </picture>
            </aside>

            <div class="panel">
                <h1 id="page-title" class="@yield('heading_size')">@yield('heading', __('Welcome back'))</h1>
                <p class="sub">@yield('subheading', __('Sign in to your 3DY account'))</p>

                @hasSection('custom-status')
                    @yield('custom-status')
                @else
                    <x-auth-session-status
                        class="status"
                        role="status"
                        aria-live="polite"
                        :status="session('status')"
                        style="--i:0"
                    />
                @endif

                @yield('content')
            </div>
        </section>
    </main>

    <script>
        (() => {
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const compact = window.matchMedia('(max-width: 860px)').matches;

            /* Reveal teks saat halaman dibuka (desktop saja; HP tampil langsung) */
            if (!reduce && !compact) {
                const chars = (el, start, step, glintAt) => {
                    if (!el) return 0;
                    const txt = el.textContent;
                    let i = 0;
                    el.setAttribute('aria-label', txt);
                    el.textContent = '';
                    txt.split(' ').forEach((word, wi) => {
                        if (wi) el.appendChild(document.createTextNode(' '));
                        const w = document.createElement('span');
                        w.className = 'w';
                        w.setAttribute('aria-hidden', 'true');
                        word.split('').forEach((ch) => {
                            const s = document.createElement('span');
                            s.className = 'c';
                            s.textContent = ch;
                            s.style.setProperty('--d', `${start + i * step}s`);
                            s.style.setProperty('--g', `${glintAt + i * step * 1.3}s`);
                            w.appendChild(s);
                            i++;
                        });
                        el.appendChild(w);
                    });
                    return i;
                };
                const words = (el, start, step) => {
                    if (!el) return;
                    const parts = el.textContent.split(' ');
                    el.setAttribute('aria-label', el.textContent);
                    el.textContent = '';
                    parts.forEach((p, idx) => {
                        if (idx) el.appendChild(document.createTextNode(' '));
                        const s = document.createElement('span');
                        s.className = 'wd';
                        s.setAttribute('aria-hidden', 'true');
                        s.textContent = p;
                        s.style.setProperty('--d', `${start + idx * step}s`);
                        el.appendChild(s);
                    });
                };
                chars(document.querySelector('.panel h1'), .3, .05, 1.2);
                chars(document.querySelector('.lockup b'), .25, .05, 1.0);
                words(document.querySelector('.brand h2'), .4, .13);
                const sub = document.querySelector('.sub');
                if (sub) {
                    const st = sub.textContent;
                    let n = 0;
                    sub.setAttribute('aria-label', st);
                    sub.textContent = '';
                    st.split('').forEach((ch) => {
                        const s = document.createElement('span');
                        s.className = 'tw';
                        s.setAttribute('aria-hidden', 'true');
                        s.textContent = ch;
                        s.style.setProperty('--d', `${.95 + n * .03}s`);
                        sub.appendChild(s);
                        n++;
                    });
                    sub.classList.add('typing');
                    setTimeout(() => sub.classList.remove('typing'), (.95 + n * .03 + 1.2) * 1000);
                }
            }
        })();
    </script>
    <script>
        // Fokus otomatis hanya di perangkat bermouse
        if (window.matchMedia('(pointer: fine)').matches && !document.querySelector('.box.bad')) {
            document.querySelector('.panel input:not([type="hidden"])')?.focus();
        }

        // Gulir ke field pertama yang error
        (() => {
            const firstError = document.querySelector('.box.bad');
            if (!firstError) return;
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            requestAnimationFrame(() => firstError.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }));
        })();
    </script>
    <script>
        document.addEventListener('visibilitychange', () => {
            document.documentElement.classList.toggle('anim-paused', document.hidden);
        });
        if (document.hidden) document.documentElement.classList.add('anim-paused');
    </script>
    @stack('scripts')
</body>
</html>
