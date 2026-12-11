@php
    /** @var \App\DTOs\Cms\PromotionDto $promotion */
    $startFormatted = !empty($promotion->start_date)
        ? \Illuminate\Support\Carbon::parse($promotion->start_date)->translatedFormat('d F Y')
        : null;
    $endFormatted = !empty($promotion->end_date)
        ? \Illuminate\Support\Carbon::parse($promotion->end_date)->translatedFormat('d F Y')
        : null;

    $periodLabel = null;
    if ($startFormatted && $endFormatted) {
        $periodLabel = __('Berlaku mulai :start hingga :end', ['start' => $startFormatted, 'end' => $endFormatted]);
    } elseif ($endFormatted) {
        $periodLabel = __('Berlaku hingga :end', ['end' => $endFormatted]);
    } elseif ($startFormatted) {
        $periodLabel = __('Berlaku mulai :start', ['start' => $startFormatted]);
    }
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.seo-meta', ['title' => $promotion->title . ' - ' . __('Promo & Penawaran - RS St. Elisabeth Semarang')])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    @vite([
        'resources/css/footer.css',
        'resources/js/components/back-to-top.js',
        'resources/css/style.css',
        'resources/css/btn-accent.css',
        'resources/css/navbar-dropdown.css',
        'resources/css/search-and-quick-access.css',
        'resources/css/top-bar.css',
        'resources/css/promotions.css',
    ])
</head>
<body class="promo-body">

    @include('components.navbar')

    <main class="promo-page promo-detail-page">
        <section class="promo-detail-hero">
            <div class="promo-container">
                <nav class="promo-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}">{{ __('Beranda') }}</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('promotions.index') }}">{{ __('Promo dan Penawaran') }}</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">{{ \Illuminate\Support\Str::limit($promotion->title, 56) }}</span>
                </nav>
            </div>
        </section>

        <section class="promo-detail-section">
            <div class="promo-container">
                <div class="promo-detail-card">
                    <div class="promo-detail-media promo-skeleton" data-promo-skeleton>
                        <img
                            src="{{ $promotion->posterUrl() }}"
                            alt="{{ $promotion->title }}"
                            width="600"
                            height="750"
                            fetchpriority="high"
                            decoding="async"
                            class="promo-poster-img"
                            data-promo-img
                        >
                    </div>

                    <div class="promo-detail-content">
                        <div class="promo-detail-badges">
                            @if ($promotion->is_featured)
                                <span class="promo-featured-tag">{{ __('PROMO UNGGULAN') }}</span>
                            @endif
                            @if ($promotion->category_name)
                                <a
                                    href="{{ route('promotions.index', ['kategori' => $promotion->category_slug]) }}"
                                    class="promo-detail-category-chip"
                                >
                                    {{ $promotion->category_name }}
                                </a>
                            @endif
                        </div>

                        <h1 class="promo-detail-title">{{ $promotion->title }}</h1>

                        @if ($periodLabel !== null)
                            <div class="promo-detail-period">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                <span>{{ $periodLabel }}</span>
                            </div>
                        @endif

                        @if (!empty($promotion->excerpt))
                            <p class="promo-detail-excerpt">{{ $promotion->excerpt }}</p>
                        @endif

                        @if (count($promotion->price_items) > 0)
                            <div class="promo-detail-prices-box">
                                <h2 class="promo-detail-subhead">{{ __('Rincian Harga Paket') }}</h2>
                                <div class="promo-detail-prices-grid">
                                    @foreach ($promotion->price_items as $item)
                                        <div class="promo-price-item">
                                            <span class="promo-price-label">{{ $item['label'] }}</span>
                                            <span class="promo-price-value">{{ $item['price'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (!empty($promotion->description))
                            <div class="promo-detail-description">
                                <h2 class="promo-detail-subhead">{{ __('Informasi Lengkap Paket') }}</h2>
                                <div class="promo-detail-richtext">
                                    {!! $promotion->description !!}
                                </div>
                            </div>
                        @endif

                        <div class="promo-detail-actions">
                            <a
                                href="{{ $promotion->whatsappUrl() }}"
                                target="_blank"
                                rel="noopener"
                                class="promo-btn promo-btn-wa"
                            >
                                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                <span>{{ __('Pesan Sekarang via WhatsApp') }}</span>
                            </a>

                            <a
                                href="{{ route('promotions.index') }}"
                                class="promo-btn promo-btn-outline"
                            >
                                {{ __('Kembali ke Daftar Promo') }}
                            </a>
                        </div>
                    </div>
                </div>

                @if ($relatedPromotions->isNotEmpty())
                    <div class="promo-related-section">
                        <div class="promo-section-head">
                            <h2 class="promo-section-title">{{ __('Promo Lainnya untuk Anda') }}</h2>
                        </div>
                        <div class="promo-grid promo-grid--related">
                            @foreach ($relatedPromotions as $related)
                                <x-promotions.promo-card :promotion="$related" />
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    @include('components.footer')
    @include('components.floating-buttons')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://kit.fontawesome.com/726e331ad1.js" crossorigin="anonymous"></script>
    @vite([
        'resources/js/navbar/navbar.js',
        'resources/js/navbar/navbar-dropdown.js',
        'resources/js/promotions/promotions.js',
    ])
    @include('components.json-ld')
</body>
</html>
