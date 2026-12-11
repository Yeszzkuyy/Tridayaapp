<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="3DY App menyatukan lead, quotation, proyek, jadwal teknisi, invoice, dan dokumen operasional Tridaya Group dalam satu alur kerja.">
    <meta name="theme-color" content="#04060f">
    <title>3DY App - Operasional Tridaya Group</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo/Logo3dylight.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: dark;
            --bg: #04060f;
            --panel: rgb(15 23 42 / .55);
            --border: rgb(148 163 184 / .18);
            --border-strong: rgb(148 163 184 / .3);
            --text: #f8fafc;
            --muted: #a5b0c5;
            --accent: #3b82f6;
            --accent-strong: #2563eb;
            --accent-soft: rgb(59 130 246 / .12);
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(1100px 560px at 50% -12%, #0b1a33 0%, transparent 62%),
                radial-gradient(760px 420px at 88% 18%, rgb(37 99 235 / .12) 0%, transparent 68%),
                var(--bg);
            color: var(--text);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            letter-spacing: -.02em;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        a { color: inherit; }
        a:focus-visible,
        button:focus-visible {
            outline: 2px solid #93c5fd;
            outline-offset: 3px;
        }

        .skip-link {
            position: absolute;
            left: 16px;
            top: -80px;
            z-index: 10;
            padding: 10px 14px;
            border-radius: 10px;
            background: #fff;
            color: #0f172a;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }
        .skip-link:focus { top: 16px; }

        .wrap { width: min(1120px, calc(100% - 40px)); margin: 0 auto; }

        .site-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 26px 0;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--text);
            text-decoration: none;
            font-weight: 800;
            font-size: 18px;
            letter-spacing: -.03em;
        }
        .brand img {
            display: block;
            width: 40px;
            height: 40px;
            object-fit: contain;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }
        .nav-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color .2s ease;
        }
        .nav-link:hover { color: var(--text); }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 20px;
            border: 1px solid transparent;
            border-radius: 12px;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background .2s ease, border-color .2s ease, color .2s ease, transform .2s ease;
        }
        .btn:active { transform: scale(.98); }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 12px 30px -14px rgb(37 99 235 / .9);
        }
        .btn-primary:hover { background: var(--accent-strong); }
        .btn-secondary {
            border-color: var(--border-strong);
            background: transparent;
            color: var(--text);
        }
        .btn-secondary:hover { border-color: #93c5fd; background: var(--accent-soft); }

        .hero {
            display: grid;
            grid-template-columns: 1.08fr .92fr;
            gap: 48px;
            align-items: center;
            padding: 56px 0 72px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 7px 12px;
            border: 1px solid rgb(96 165 250 / .35);
            border-radius: 999px;
            background: var(--accent-soft);
            color: #bfdbfe;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .eyebrow-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #60a5fa;
        }

        h1 {
            max-width: 640px;
            margin: 20px 0 18px;
            font-size: clamp(2.25rem, 5vw, 3.55rem);
            line-height: 1.08;
            letter-spacing: -.045em;
        }
        .hero-copy {
            max-width: 560px;
            margin: 0;
            color: var(--muted);
            font-size: 1.05rem;
            line-height: 1.75;
        }
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 30px;
        }
        .hero-visual {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .hero-visual img {
            display: block;
            width: min(100%, 430px);
            height: auto;
            filter: drop-shadow(0 30px 60px rgb(2 6 23 / .7));
        }

        .section-heading {
            margin: 0 0 8px;
            font-size: clamp(1.45rem, 3vw, 1.9rem);
            letter-spacing: -.035em;
        }
        .section-copy {
            max-width: 620px;
            margin: 0 0 26px;
            color: var(--muted);
            font-size: .98rem;
            line-height: 1.7;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            padding-bottom: 64px;
        }
        .card {
            padding: 24px;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: var(--panel);
        }
        .card-icon {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            border-radius: 13px;
            background: var(--accent-soft);
            color: #93c5fd;
        }
        .card-icon svg { width: 22px; height: 22px; }
        .card h3 {
            margin: 18px 0 8px;
            font-size: 1.05rem;
            letter-spacing: -.02em;
        }
        .card p {
            margin: 0;
            color: var(--muted);
            font-size: .94rem;
            line-height: 1.65;
        }

        .flow {
            padding: 34px 0 44px;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }
        .flow-list {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin: 22px 0 0;
            padding: 0;
            list-style: none;
        }
        .flow-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--muted);
            font-size: .92rem;
            line-height: 1.45;
        }
        .flow-number {
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            width: 34px;
            height: 34px;
            border: 1px solid rgb(96 165 250 / .35);
            border-radius: 50%;
            background: var(--accent-soft);
            color: #bfdbfe;
            font-size: 12px;
            font-weight: 800;
        }

        .site-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            padding: 30px 0 42px;
            color: var(--muted);
            font-size: 13px;
        }
        .footer-links {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }
        .footer-links a {
            color: var(--muted);
            text-decoration: underline;
            text-decoration-color: rgb(148 163 184 / .45);
            text-underline-offset: 4px;
            transition: color .2s ease, text-decoration-color .2s ease;
        }
        .footer-links a:hover {
            color: var(--text);
            text-decoration-color: #93c5fd;
        }

        @media (max-width: 900px) {
            .hero {
                grid-template-columns: 1fr;
                gap: 28px;
                padding: 36px 0 56px;
            }
            .hero-visual { order: -1; }
            .hero-visual img { width: min(76%, 330px); }
            .features { grid-template-columns: 1fr; padding-bottom: 48px; }
            .flow-list { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 560px) {
            .wrap { width: min(1120px, calc(100% - 28px)); }
            .site-header { padding: 20px 0; }
            .nav-link { display: none; }
            .hero { padding-top: 26px; }
            .hero-copy { font-size: .98rem; }
            .hero-actions .btn { width: 100%; }
            .flow-list { grid-template-columns: 1fr; }
            .site-footer { align-items: flex-start; flex-direction: column; }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>
    <a href="#konten" class="skip-link">Lewati ke konten</a>

    <header class="wrap site-header">
        <a href="{{ url('/') }}" class="brand" aria-label="3DY App">
            <picture>
                <source srcset="{{ asset('images/logo/Logo3dylight-256.webp') }}" type="image/webp">
                <img src="{{ asset('images/logo/Logo3dylight.png') }}" alt="" width="40" height="40" fetchpriority="high" decoding="async">
            </picture>
            <span>3DY App</span>
        </a>

        <nav class="nav" aria-label="Navigasi utama">
            <a href="#fitur" class="nav-link">Fitur</a>
            <a href="#alur" class="nav-link">Alur kerja</a>
            <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
        </nav>
    </header>

    <main id="konten">
        <section class="wrap hero" aria-labelledby="hero-title">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span>Internal 3DY Group</p>
                <h1 id="hero-title">Satu aplikasi untuk operasional Tridaya Group.</h1>
                <p class="hero-copy">
                    Kelola lead, quotation, proyek, jadwal teknisi, invoice, dan dokumen dalam satu alur kerja
                    yang rapi. Semua tim melihat informasi yang sama, dari prospek sampai pembayaran.
                </p>
                <div class="hero-actions">
                    <a href="{{ route('login') }}" class="btn btn-primary">Masuk ke Aplikasi</a>
                    <a href="#fitur" class="btn btn-secondary">Lihat fitur</a>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <picture>
                    <source srcset="{{ asset('images/Login-Page/finaldesign-cut.webp') }}" type="image/webp">
                    <img src="{{ asset('images/Login-Page/finaldesign-cut.png') }}" alt="" width="1024" height="1024" loading="eager" decoding="async" fetchpriority="high">
                </picture>
            </div>
        </section>

        <section id="fitur" class="wrap" aria-labelledby="fitur-title">
            <h2 id="fitur-title" class="section-heading">Yang bisa dikerjakan di 3DY App</h2>
            <p class="section-copy">
                Aplikasi ini dipakai karyawan 3DY Group untuk pekerjaan harian, bukan untuk pelanggan umum.
            </p>

            <div class="features">
                <article class="card">
                    <span class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 17l6-6 4 4 7-8"/><path d="M14 7h6v6"/>
                        </svg>
                    </span>
                    <h3>Sales dan Marketing</h3>
                    <p>Lead masuk, follow-up, meeting, quotation, dan PO customer tercatat dalam satu pipeline yang mudah ditelusuri.</p>
                </article>

                <article class="card">
                    <span class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-2.5 2.5-2.5z"/>
                        </svg>
                    </span>
                    <h3>Proyek dan Teknisi</h3>
                    <p>Jadwal survey, instalasi, work result, dan BAST tersambung ke proyek sehingga progres teknis selalu terlihat.</p>
                </article>

                <article class="card">
                    <span class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6"/>
                        </svg>
                    </span>
                    <h3>Admin dan Keuangan</h3>
                    <p>Invoice, pembayaran, procurement, dan dokumen transaksi tersimpan rapi dengan akses sesuai peran.</p>
                </article>
            </div>
        </section>

        <section id="alur" class="flow" aria-labelledby="alur-title">
            <div class="wrap">
                <h2 id="alur-title" class="section-heading">Alur kerja dari lead sampai lunas</h2>
                <p class="section-copy">Setiap tahap punya status dan penanggung jawab yang jelas.</p>
                <ol class="flow-list">
                    <li class="flow-item"><span class="flow-number" aria-hidden="true">1</span><span>Lead masuk dan dikualifikasi</span></li>
                    <li class="flow-item"><span class="flow-number" aria-hidden="true">2</span><span>Quotation disusun dan disetujui</span></li>
                    <li class="flow-item"><span class="flow-number" aria-hidden="true">3</span><span>Proyek dijalankan tim teknis</span></li>
                    <li class="flow-item"><span class="flow-number" aria-hidden="true">4</span><span>Invoice dan pembayaran selesai</span></li>
                </ol>
            </div>
        </section>
    </main>

    <footer class="wrap site-footer">
        <span>&copy; {{ date('Y') }} Tridaya Group. 3DY App untuk karyawan.</span>
        <div class="footer-links">
            <a href="{{ route('privacy.policy') }}">Kebijakan Privasi</a>
            <a href="{{ route('terms.service') }}">Syarat &amp; Ketentuan</a>
            <a href="mailto:yehezkielmayogi.ptnti@gmail.com">yehezkielmayogi.ptnti@gmail.com</a>
        </div>
    </footer>
</body>
</html>
