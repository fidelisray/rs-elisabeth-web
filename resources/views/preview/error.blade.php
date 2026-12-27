<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.seo-meta', [
        'title' => $errorTitle . ' - RS St. Elisabeth Semarang',
        'noindex' => true,
    ])
    @vite([
        'resources/css/vendor.css',
        'resources/css/footer.css',
        'resources/css/style.css',
        'resources/css/navbar-dropdown.css',
        'resources/css/top-bar.css',
    ])
</head>
<body>

    @include('components.navbar')

    <main id="main-content" tabindex="-1" class="py-5" style="min-height: 60vh; background: linear-gradient(180deg, #ffffff 0%, #eef7fd 100%);">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center bg-white">
                        <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 68px; height: 68px; background-color: rgba(2, 97, 153, 0.1); color: #026199;">
                            <i class="fa-solid fa-shield-halved fs-2" aria-hidden="true"></i>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1 mb-3 mx-auto">HTTP {{ $statusCode }}</span>
                        <h1 class="h4 fw-bold mb-3" style="color: #0f2744;">{{ $errorTitle }}</h1>
                        <p class="text-muted mb-4">{{ $errorMessage }}</p>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="{{ url('/') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                {{ __('Kembali ke Beranda') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('components.footer')
    @vite([
        'resources/js/vendor.js',
        'resources/js/navbar/navbar.js',
        'resources/js/navbar/navbar-dropdown.js',
    ])
</body>
</html>
