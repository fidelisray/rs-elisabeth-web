<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.seo-meta', ['title' => __('Promo & Penawaran - RS St. Elisabeth Semarang')])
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

    <main class="promo-page" data-promo-catalog data-initial-category="{{ $initialCategory ?? '' }}">
        @include('components.hero-section', [
            'customClass' => 'promo-hero-section',
            'badgeIcon' => 'fa-solid fa-tag',
            'badgeText' => __('PROMO & PAKET LAYANAN'),
            'title' => __('Paket kesehatan pilihan untuk Anda dan keluarga'),
            'subtitle' => __('Temukan promo vaksinasi, medical check-up, laboratorium, dan rehabilitasi medik. Pesan langsung lewat WhatsApp, tim kami siap membantu.'),
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Promo dan Penawaran')],
            ],
        ])

        @if ($promotions->isNotEmpty())
            <section
                id="promotions-list"
                class="promo-catalog-section"
                aria-label="{{ __('Daftar Promo & Paket Layanan') }}"
                style="background: radial-gradient(circle 360px at 12% 20%, rgba(0, 143, 215, 0.08), rgba(0, 143, 215, 0) 70%), linear-gradient(180deg, #ffffff 0%, #ecf4fb 100%);"
            >
                <x-promotions.filter-bar
                    :categories="$categories"
                    :total-count="$promotions->count()"
                    :active-category="$initialCategory ?? ''"
                />

                <div class="promo-container promo-catalog-body">
                    @if ($featuredPromotion !== null)
                        <div class="promo-featured-wrap" data-promo-featured-wrap>
                            <x-promotions.featured-card :promotion="$featuredPromotion" />
                        </div>
                    @endif

                    <div class="promo-grid-section" data-promo-grid-section @if($otherPromotions->isEmpty()) hidden @endif>
                        <div class="promo-section-head">
                            <h2 class="promo-section-title">{{ __('Paket Layanan Lainnya') }}</h2>
                            <span
                                class="promo-section-count"
                                data-promo-count
                                data-count-template="{{ __(':count paket tersedia') }}"
                                aria-live="polite"
                            >
                                {{ __(':count paket tersedia', ['count' => $otherPromotions->count()]) }}
                            </span>
                        </div>

                        <div class="promo-grid" data-promo-grid>
                            @foreach ($otherPromotions as $promo)
                                <x-promotions.promo-card :promotion="$promo" />
                            @endforeach
                        </div>
                    </div>

                    <div
                        class="promo-filter-empty"
                        id="promoFilterEmpty"
                        data-promo-filter-empty
                        role="status"
                        aria-live="polite"
                        hidden
                    >
                        <p class="promo-filter-empty-text">{{ __('Belum ada promo di kategori ini') }}</p>
                        <button
                            type="button"
                            class="promo-btn promo-btn-primary"
                            data-promo-reset-filter
                        >
                            {{ __('Lihat semua promo') }}
                        </button>
                    </div>

                    <aside id="promo-cta-banner" class="promo-cta-card" aria-labelledby="promoCtaHeading">
                        <div class="promo-cta-content">
                            <h2 class="cta-title" id="promoCtaHeading">
                                {{ __('Bingung memilih paket yang tepat?') }}
                            </h2>
                            <p class="cta-subtitle">
                                {{ __('Konsultasikan kebutuhan Anda dengan tim kami, gratis dan tanpa komitmen.') }}
                            </p>
                            <div class="promo-cta-actions">
                                <a
                                    href="{{ $generalWaUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn-cta-white"
                                >
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                    <span>{{ __('Tanya via WhatsApp') }}</span>
                                </a>
                                <a
                                    href="https://regonline.rs-elisabeth.com"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn-cta-outline"
                                >
                                    <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                                    <span>{{ __('Daftar Online') }}</span>
                                </a>
                                <a href="tel:0248502244" class="btn-cta-outline">
                                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                    <span>(024) 8502244</span>
                                </a>
                            </div>
                        </div>
                    </aside>
                </div>

                {{-- Modal Pratinjau Detail Promosi (terbuka saat klik area kartu promo) --}}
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
                                                <a id="promoModalWaBtn" href="{{ $generalWaUrl }}" target="_blank" rel="noopener" class="promo-btn promo-btn-wa flex-grow-1">
                                                    <i class="fa-brands fa-whatsapp fs-5" aria-hidden="true"></i>
                                                    <span>{{ __('Hubungi Kami') }}</span>
                                                </a>
                                                <a id="promoModalDetailBtn" href="{{ route('promotions.index') }}" class="promo-btn promo-btn-outline flex-grow-1">
                                                    {{ __('Lihat Halaman Detail') }}
                                                </a>
                                                {{-- [TEMP HIDDEN: CRM Leads]
                                                @php
                                                    $crmLeadEnabled = \App\Support\CrmLeadFeature::isSourceEnabled('promotion');
                                                @endphp
                                                @if ($crmLeadEnabled)
                                                    <button
                                                        type="button"
                                                        id="promoModalLeadBtn"
                                                        class="btn btn-outline-primary px-4 py-2 rounded-pill fw-semibold d-flex align-items-center flex-grow-1 justify-content-center"
                                                        style="min-height: 44px;"
                                                        data-crm-lead-trigger
                                                        data-lead-source-type="promotion"
                                                        data-lead-source-id=""
                                                        data-lead-context-title=""
                                                    >
                                                        <i class="fa-regular fa-envelope me-2" aria-hidden="true"></i> {{ __('Minta Info') }}
                                                    </button>
                                                @endif
                                                --}}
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
        @else
            <section
                id="promotions-list"
                class="promo-catalog-section promo-catalog-section--empty"
                style="background: radial-gradient(circle 360px at 12% 20%, rgba(0, 143, 215, 0.08), rgba(0, 143, 215, 0) 70%), linear-gradient(180deg, #ffffff 0%, #ecf4fb 100%);"
            >
                <div class="promo-container">
                    <x-empty-state
                        icon="fa-solid fa-tags"
                        :title="__('Belum Ada Paket & Promo')"
                        :description="__('Saat ini belum ada penawaran spesial terbaru. Silakan periksa kembali nanti untuk promo menarik dari kami.')"
                        heading-tag="h2"
                    >
                        <a
                            href="{{ $generalWaUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="empty-state-btn empty-state-btn--whatsapp"
                        >
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span>{{ __('Tanya via WhatsApp') }}</span>
                        </a>
                    </x-empty-state>
                </div>
            </section>
        @endif
    </main>

    {{-- [TEMP HIDDEN: CRM Leads]
    @if ($crmLeadEnabled ?? false)
        @include('components.crm-lead-modal')
    @endif
    --}}
    @include('components.footer')
    @include('components.floating-buttons')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://kit.fontawesome.com/726e331ad1.js" crossorigin="anonymous"></script>
    @php
        $pageScripts = [
            'resources/js/navbar/navbar.js',
            'resources/js/navbar/navbar-dropdown.js',
            'resources/js/promotions/promotions.js',
        ];
    @endphp
    {{-- [TEMP HIDDEN: CRM Leads]
    @php
        if ($crmLeadEnabled ?? false) {
            $pageScripts[] = 'resources/js/components/crm-lead-modal.js';
        }
    @endphp
    --}}
    @vite($pageScripts)
    @include('components.json-ld')
</body>
</html>
