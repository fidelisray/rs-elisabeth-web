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
        'resources/css/promotions.css',
    ])
</head>
<body class="promo-body">

    @include('components.navbar')

    <main class="promo-page" data-promo-catalog data-initial-category="{{ $initialCategory ?? '' }}">
        <section class="promo-hero" aria-labelledby="promoHeroHeading">
            <div class="promo-container">
                <span class="promo-hero-eyebrow">{{ __('PROMO & PAKET LAYANAN') }}</span>
                <h1 class="promo-hero-title" id="promoHeroHeading">
                    {{ __('Paket kesehatan pilihan untuk Anda dan keluarga') }}
                </h1>
                <p class="promo-hero-subtitle">
                    {{ __('Temukan promo vaksinasi, medical check-up, laboratorium, dan rehabilitasi medik. Pesan langsung lewat WhatsApp, tim kami siap membantu.') }}
                </p>
            </div>
        </section>

        @if ($promotions->isNotEmpty())
            <x-promotions.filter-bar
                :categories="$categories"
                :total-count="$promotions->count()"
                :active-category="$initialCategory ?? ''"
            />

            <section id="promotions-list" class="promo-catalog-section" aria-label="{{ __('Daftar Promo & Paket Layanan') }}">
                <div class="promo-container">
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

                    <aside class="promo-cta-banner" aria-labelledby="promoCtaHeading">
                        <div class="promo-cta-copy">
                            <h2 class="promo-cta-title" id="promoCtaHeading">
                                {{ __('Bingung memilih paket yang tepat?') }}
                            </h2>
                            <p class="promo-cta-desc">
                                {{ __('Konsultasikan kebutuhan Anda dengan tim kami, gratis dan tanpa komitmen.') }}
                            </p>
                        </div>

                        <a
                            href="{{ $generalWaUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="promo-btn promo-btn-wa promo-cta-btn"
                        >
                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                            <span>{{ __('Tanya via WhatsApp') }}</span>
                        </a>
                    </aside>
                </div>
            </section>
        @else
            <section id="promotions-list" class="promo-catalog-section promo-catalog-section--empty">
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
    @php
        $crmLeadEnabled = \App\Support\CrmLeadFeature::isSourceEnabled('promotion');
    @endphp
    @if ($crmLeadEnabled)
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
