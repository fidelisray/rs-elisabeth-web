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
        'resources/css/hero.css',
        'resources/css/promotions.css',
    ])
</head>
<body class="promo-body">

    @include('components.navbar')

    <main class="promo-page promo-detail-page">
        @include('components.hero-section', [
            'badgeIcon' => 'fa-solid fa-tag',
            'badgeText' => $promotion->category_name ?: __('PROMO & PAKET LAYANAN'),
            'title' => $promotion->title,
            'subtitle' => $periodLabel,
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Promo dan Penawaran'), 'url' => route('promotions.index')],
                ['label' => \Illuminate\Support\Str::limit($promotion->title, 48)],
            ],
        ])

        <section
            id="promotions-list"
            class="promo-detail-section"
            style="background: radial-gradient(circle 360px at 12% 20%, rgba(0, 143, 215, 0.08), rgba(0, 143, 215, 0) 70%), linear-gradient(180deg, #ffffff 0%, #ecf4fb 100%);"
        >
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

                        <h2 class="promo-detail-title">{{ $promotion->title }}</h2>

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
                                <h3 class="promo-detail-subhead">{{ __('Rincian Harga Paket') }}</h3>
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
                                <h3 class="promo-detail-subhead">{{ __('Informasi Lengkap Paket') }}</h3>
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

            {{-- Modal Pratinjau untuk klik kartu promo terkait --}}
            <div class="modal fade" id="promoModal" tabindex="-1" aria-labelledby="promoModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-xl">
                    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3 z-3 bg-white p-2 rounded-circle shadow-sm" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}" style="opacity: 0.9;"></button>
                        <div class="modal-body p-0">
                            <div class="row g-0">
                                <div class="col-md-6 d-flex align-items-center justify-content-center bg-light">
                                    <img src="" id="promoModalImg" class="img-fluid w-100 h-100" style="object-fit: contain; max-height: 85vh;" alt="{{ __('Promo') }}">
                                </div>
                                <div class="col-md-6 p-4 p-md-5 d-flex flex-column justify-content-center bg-white">
                                    <span id="promoModalCategory" data-default-label="{{ __('Info Spesial') }}" class="text-uppercase fw-bold small mb-2" style="color: var(--secondary-color); letter-spacing: 0.08em;">{{ __('Info Spesial') }}</span>
                                    <h2 id="promoModalTitle" class="fw-bold mb-4" style="color: var(--primary-color);"></h2>
                                    <div id="promoModalDesc" class="text-secondary fs-6 lh-base mb-4"></div>

                                    <div class="mt-auto border-top pt-4">
                                        <p class="text-muted fw-semibold mb-3">{{ __('Dapatkan penawaran ini sekarang!') }}</p>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a id="promoModalWaBtn" href="{{ $promotion->whatsappUrl() }}" target="_blank" rel="noopener" class="promo-btn promo-btn-wa flex-grow-1">
                                                <i class="fa-brands fa-whatsapp fs-5" aria-hidden="true"></i>
                                                <span>{{ __('Hubungi Kami') }}</span>
                                            </a>
                                            <a id="promoModalDetailBtn" href="{{ route('promotions.index') }}" class="promo-btn promo-btn-outline flex-grow-1">
                                                {{ __('Lihat Halaman Detail') }}
                                            </a>
                                            <button type="button" class="promo-btn promo-btn-dismiss" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
