<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gangguan Server — KampusLMS</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #FAF8F5;
            color: #0F172A;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        header {
            background-color: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.875rem 1.5rem;
        }
        .header-inner {
            max-width: 80rem;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            text-decoration: none;
            color: #0F172A;
            font-weight: 700;
            font-size: 0.875rem;
            letter-spacing: -0.01em;
        }
        .brand-icon {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 0.5rem;
            background-color: #111111;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .brand-sub { color: #475569; font-weight: 400; }
        .brand-dot { color: #8FA895; }
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1.25rem;
        }
        .doodle-wrap {
            margin-bottom: 0.75rem;
        }
        .doodle-img {
            width: 12rem;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .doodle-shadow {
            width: 10rem;
            height: 0.5rem;
            margin: 0.25rem auto 0;
            border-radius: 9999px;
            background: radial-gradient(ellipse at center, rgba(47, 52, 55, 0.2) 0%, rgba(47, 52, 55, 0) 70%);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 500;
            background-color: #FFF1F2;
            border: 1px solid #FECDD3;
            color: #9F1239;
            margin-bottom: 0.75rem;
        }
        .badge-dot {
            width: 0.375rem;
            height: 0.375rem;
            border-radius: 9999px;
            background-color: #E11D48;
        }
        h1 {
            margin: 0 0 0.5rem;
            font-size: clamp(1.5rem, 3vw, 1.875rem);
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0F172A;
        }
        p.desc {
            margin: 0 auto 2rem;
            max-width: 28rem;
            font-size: 0.875rem;
            line-height: 1.625;
            color: #475569;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .btn-primary {
            background-color: #111111;
            color: #FFFFFF;
            border: 1px solid #111111;
        }
        .btn-primary:hover { background-color: #27272A; }
        .btn-outline {
            background-color: #FFFFFF;
            color: #334155;
            border: 1px solid #CBD5E1;
        }
        .btn-outline:hover { background-color: #F8FAFC; border-color: #94A3B8; }
        footer {
            background-color: #FFFFFF;
            border-top: 1px solid #E2E8F0;
            padding: 1rem 1.5rem;
            font-size: 0.75rem;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
    <header role="banner">
        <div class="header-inner">
            <a href="/" class="brand" aria-label="Beranda KampusLMS">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                    </svg>
                </span>
                <span>Kampus<span class="brand-sub">LMS</span><span class="brand-dot">.</span></span>
            </a>
        </div>
    </header>

    <main>
        <div class="doodle-wrap">
            <img src="/images/illustrations/opendoodles-meditating.svg" alt="" aria-hidden="true" class="doodle-img" onerror="this.style.display='none'">
            <div class="doodle-shadow" aria-hidden="true"></div>
        </div>

        <span class="badge">
            <span class="badge-dot" aria-hidden="true"></span>
            Error 500 · Gangguan Server
        </span>

        <h1>Terjadi Kendala di Sisi Server</h1>

        <p class="desc">
            Maaf, server mengalami gangguan teknis saat memproses permintaan Anda. Silakan tunggu beberapa saat lalu muat ulang halaman, atau kembali ke beranda.
        </p>

        <div class="actions">
            <button type="button" onclick="window.location.reload()" class="btn btn-primary">
                <svg width="16" height="16" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Coba muat ulang</span>
            </button>
            <a href="/" class="btn btn-outline">
                <svg width="16" height="16" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span>Kembali ke beranda</span>
            </a>
        </div>
    </main>

    <footer role="contentinfo">
        &copy; {{ date('Y') }} <strong>KampusLMS</strong> · Kelompok 05 (SI2514024) · Sistem Informasi ITK
    </footer>
</body>
</html>
