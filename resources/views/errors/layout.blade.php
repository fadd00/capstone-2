<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ config('app.name', 'SIM PPTQ Ibnu Juraimi') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ibnu-juraimi.png') }}">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
        }
        .card {
            width: 100%;
            max-width: 30rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.12);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            margin-bottom: 1.5rem;
            color: #172554;
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
        }
        .brand img {
            height: 2.25rem;
            width: auto;
        }
        .code {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        h1 {
            margin: 1rem 0 0.5rem;
            font-size: 1.375rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }
        p {
            margin: 0;
            font-size: 0.9375rem;
            color: #475569;
        }
        .actions {
            margin-top: 1.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.75rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.625rem;
            padding: 0.5rem 1.25rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .btn-primary {
            background: #047857;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #065f46;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover {
            background: #f1f5f9;
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('images/logo-ibnu-juraimi.png') }}" alt="Logo PPTQ Ibnu Juraimi">
            <span>{{ config('app.name', 'SIM PPTQ Ibnu Juraimi') }}</span>
        </a>
        <div>
            <span class="code">Kesalahan @yield('code')</span>
        </div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <button type="button" class="btn btn-secondary" onclick="window.history.back()">Kembali</button>
                <a href="{{ url('/') }}" class="btn btn-primary">Ke Beranda</a>
            @endif
        </div>
    </main>
</body>
</html>
