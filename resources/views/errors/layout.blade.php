@php
    $safeTrans = static function (string $key): string {
        try {
            $translated = __($key);

            return is_string($translated) ? $translated : $key;
        } catch (\Throwable) {
            return $key;
        }
    };

    $errorLocale = 'id';
    try {
        $resolvedLocale = app()->getLocale();
        if (is_string($resolvedLocale) && $resolvedLocale !== '') {
            $errorLocale = $resolvedLocale;
        }
    } catch (\Throwable) {
        $errorLocale = 'id';
    }

    $isChristmas = isset($activeSiteTheme)
        && is_object($activeSiteTheme)
        && (($activeSiteTheme->theme_key ?? null) === 'christmas');

    $homeHref = '/';
    $doctorHref = '/dokter';
    $logoSrc = '/images/logo.png';
    $iconSrc = '/images/web-icon.webp';
    try {
        $homeHref = url('/');
        $doctorHref = url('/dokter');
        $logoSrc = asset('images/logo.png');
        $iconSrc = asset('images/web-icon.webp');
    } catch (\Throwable) {
        // Fallback ke path relatif agar halaman error tetap dirender saat bootstrap gagal.
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $errorLocale) }}" data-error-theme="{{ $isChristmas ? 'christmas' : 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') | @yield('title') | RS St. Elisabeth Semarang</title>
    <link rel="icon" type="image/webp" href="{{ $iconSrc }}">
    <style>
        :root {
            --err-bg: {{ $isChristmas ? '#fdf8f5' : '#f4f8fb' }};
            --err-surface: #ffffff;
            --err-border: {{ $isChristmas ? '#eedce2' : '#d7e5f0' }};
            --err-primary: {{ $isChristmas ? '#881337' : '#026199' }};
            --err-primary-hover: {{ $isChristmas ? '#6d0e2b' : '#024d7a' }};
            --err-badge-bg: {{ $isChristmas ? '#fbe9ef' : '#e6f2fa' }};
            --err-badge-text: {{ $isChristmas ? '#70102d' : '#025180' }};
            --err-accent: {{ $isChristmas ? '#b8862d' : '#008fd7' }};
            --err-heading: #0f2744;
            --err-body: #334155;
            --err-muted: #475569;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background-color: var(--err-bg);
            color: var(--err-body);
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .error-shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .error-card {
            width: 100%;
            max-width: 600px;
            background: var(--err-surface);
            border: 1px solid var(--err-border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 18px 40px -24px rgba(15, 39, 68, 0.22);
        }

        .error-card-bar {
            height: 5px;
            background: linear-gradient(90deg, var(--err-primary) 0%, var(--err-accent) 100%);
        }

        .error-card-body {
            padding: 36px 32px 32px;
        }

        .error-brand {
            display: flex;
            align-items: center;
            margin-bottom: 28px;
        }

        .error-brand img {
            height: 48px;
            width: auto;
            max-width: 100%;
            display: block;
            object-fit: contain;
        }

        .error-code-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 14px;
            border-radius: 999px;
            background-color: var(--err-badge-bg);
            color: var(--err-badge-text);
            font-size: 0.875rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            margin-bottom: 16px;
        }

        .error-title {
            margin: 0 0 12px;
            font-size: clamp(1.5rem, 3vw, 1.95rem);
            font-weight: 800;
            line-height: 1.25;
            color: var(--err-heading);
            letter-spacing: -0.02em;
        }

        .error-description {
            margin: 0 0 28px;
            font-size: 1rem;
            color: var(--err-body);
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 28px;
        }

        .error-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 12px 22px;
            border-radius: 999px;
            font-size: 0.95rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }

        .error-btn:focus-visible {
            outline: 3px solid var(--err-primary);
            outline-offset: 2px;
        }

        .error-btn-primary {
            background-color: var(--err-primary);
            color: #ffffff;
        }

        .error-btn-primary:hover {
            background-color: var(--err-primary-hover);
        }

        .error-btn-secondary {
            background-color: #ffffff;
            color: var(--err-heading);
            border-color: var(--err-border);
        }

        .error-btn-secondary:hover {
            background-color: var(--err-bg);
            border-color: var(--err-primary);
        }

        .error-footer {
            padding-top: 20px;
            border-top: 1px solid var(--err-border);
            font-size: 0.875rem;
            color: var(--err-muted);
        }

        .error-footer strong {
            color: var(--err-heading);
        }

        @media (max-width: 575.98px) {
            .error-card-body {
                padding: 28px 20px 24px;
            }

            .error-actions {
                flex-direction: column;
            }

            .error-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="error-shell" role="main">
        <section class="error-card" aria-labelledby="errorPageTitle">
            <div class="error-card-bar" aria-hidden="true"></div>
            <div class="error-card-body">
                <div class="error-brand">
                    <img src="{{ $logoSrc }}" alt="RS St. Elisabeth Semarang">
                </div>

                <div class="error-code-badge">
                    {{ $safeTrans('Kode Status') }} @yield('code')
                </div>

                <h1 id="errorPageTitle" class="error-title">@yield('title')</h1>
                <p class="error-description">@yield('description')</p>

                <div class="error-actions">
                    @hasSection('primary_action')
                        @yield('primary_action')
                    @else
                        <a href="{{ $homeHref }}" class="error-btn error-btn-primary">
                            {{ $safeTrans('Kembali ke Beranda') }}
                        </a>
                    @endif

                    @hasSection('secondary_action')
                        @yield('secondary_action')
                    @else
                        <a href="{{ $doctorHref }}" class="error-btn error-btn-secondary">
                            {{ $safeTrans('Cari Dokter') }}
                        </a>
                    @endif
                </div>

                <div class="error-footer">
                    <strong>{{ $safeTrans('Butuh bantuan segera?') }}</strong>
                    {{ $safeTrans('Hubungi layanan informasi RS St. Elisabeth Semarang di (024) 8310076.') }}
                </div>
            </div>
        </section>
    </main>
    <script nonce="{{ Vite::cspNonce() }}">
        document.querySelector('[data-reload-page]')?.addEventListener('click', () => window.location.reload());
    </script>
</body>
</html>
