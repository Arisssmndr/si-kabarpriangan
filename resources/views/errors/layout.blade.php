<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code', 'Error') - @yield('title', 'Terjadi Kesalahan') | SIKAPRI</title>
    <link rel="icon" href="{{ asset('kabarpriangan.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 36px 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
        }
        .brand img {
            height: 36px;
            width: auto;
            object-fit: contain;
        }
        .brand-text {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #0e527b;
            text-transform: uppercase;
        }
        .code-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 14px;
            border-radius: 9999px;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0a72ac;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            margin-bottom: 16px;
        }
        .icon-wrap {
            width: 68px;
            height: 68px;
            margin: 0 auto 18px;
            border-radius: 16px;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0a72ac;
        }
        h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
            margin-bottom: 10px;
        }
        p {
            font-size: 14px;
            line-height: 1.6;
            color: #64748b;
            margin-bottom: 28px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 42px;
            padding: 0 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid transparent;
        }
        .btn-primary {
            background-color: #0a72ac;
            color: #ffffff;
        }
        .btn-primary:hover {
            background-color: #0e527b;
        }
        .btn-secondary {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            color: #334155;
        }
        .btn-secondary:hover {
            background-color: #e2e8f0;
        }
        .footer-note {
            margin-top: 20px;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <img src="{{ asset('kabarpriangan.png') }}" alt="Kabar Priangan">
            <span class="brand-text">SIKAPRI &bull; Kabar Priangan</span>
        </div>

        <div class="icon-wrap">
            @yield('icon')
        </div>

        <div class="code-pill">KODE @yield('code', 'ERROR')</div>

        <h1>@yield('title', 'Halaman Tidak Tersedia')</h1>
        <p>@yield('message', 'Maaf, permintaan Anda tidak dapat diproses saat ini.')</p>

        <div class="actions">
            @yield('actions')
        </div>
    </div>

    <div class="footer-note">
        &copy; {{ date('Y') }} Harian Umum Kabar Priangan. Sistem Informasi Terpadu.
    </div>
</body>
</html>
