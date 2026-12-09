<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FAF8F5">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>503 · Layanan Dalam Pemeliharaan — KampusLMS</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #FAF8F5;
            color: #0F172A;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            line-height: 1.5;
        }
        .card {
            width: 100%;
            max-width: 34rem;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            padding: 2.25rem 2rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            text-align: center;
        }
        .badge {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #92400E;
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            padding: 0.25rem 0.7rem;
            border-radius: 9999px;
            margin-bottom: 1.25rem;
        }
        h1 { font-size: 1.5rem; font-weight: 700; letter-spacing: -0.02em; color: #0F172A; margin-bottom: 0.65rem; }
        p { font-size: 0.875rem; color: #475569; max-width: 26rem; margin: 0 auto 1.75rem; }
        .actions { display: flex; flex-wrap: wrap; gap: 0.65rem; justify-content: center; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.6rem 1.15rem;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #0F172A;
            background: #0F172A;
            color: #FFFFFF;
        }
        .btn:hover { background: #1E293B; }
        footer { margin-top: 2rem; font-size: 0.75rem; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <main class="card" role="main">
        <span class="badge">503 · PEMELIHARAAN</span>
        <h1>KampusLMS sedang dalam pemeliharaan</h1>
        <p>Sistem sedang diperbarui sementara untuk meningkatkan kualitas layanan. Silakan muat ulang halaman ini beberapa menit lagi.</p>
        <div class="actions">
            <button type="button" class="btn" onclick="window.location.reload()">Muat Ulang Halaman</button>
        </div>
    </main>
    <footer>KampusLMS · Sistem Informasi ITK</footer>
</body>
</html>
