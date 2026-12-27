@php
    $pageDescription = __('Ikuti perkembangan terbaru, inovasi medis, dan informasi kesehatan dari Rumah Sakit St. Elisabeth Semarang.');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('components.seo-meta', [
            'title' => __('ElisaNews - RS St. Elisabeth Semarang'),
            'seoDescription' => $pageDescription,
            'seoUrls' => \App\Support\LocalizedUrl::forPage($newsList->currentPage() > 1 ? route('news.index', ['page' => $newsList->currentPage()]) : route('news.index')),
        ])
        @vite([
            'resources/css/vendor.css',
            'resources/css/footer.css',
        'resources/js/components/back-to-top.js',
            'resources/css/style.css',
            'resources/css/btn-accent.css',
            'resources/css/hero.css',
            'resources/css/news.css',
            'resources/css/navbar-dropdown.css',
            'resources/css/top-bar.css',
            'resources/css/search-and-quick-access.css',
        ])
    </head>
    <body>

    @include('components.navbar')

    <main id="main-content" tabindex="-1">

        @include('components.hero-section', [
            'badgeIcon' => 'fa-solid fa-newspaper',
            'badgeText' => __('Kabar & Informasi'),
            'title' => 'ElisaNews',
            'subtitle' => $pageDescription,
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('ElisaNews')],
            ],
        ])
        
        <section class="news-section">
            <div class="container">
                <div class="row g-4">
                    @forelse($newsList as $item)
                    <div class="col-md-6 col-lg-4">
                        <div class="news-card">
                            <div class="news-card-img-wrapper">
                                <a href="{{{ route('news.show', ['slug' => $item->slug]) }}}">
                                    <img src="{{ $item->image_url ?? Vite::asset('resources/images/hero-960.webp') }}" class="news-card-img" alt="{{ $item->title }}">
                                </a>
                            </div>
                            <div class="news-card-body">
                                <div class="news-date d-flex justify-content-between align-items-center mb-3">
                                    <span>
                                        <i class="fa-regular fa-calendar"></i>
                                        {{ $item->effectivePublishedAt()?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}
                                    </span>
                                    <span class="badge bg-primary rounded-pill" style="font-size: 0.75rem;">{{ $item->category ?? __('Berita Umum') }}</span>
                                </div>
                                <a href="{{{ route('news.show', ['slug' => $item->slug]) }}}">
                                    <h3 class="news-title">{{ $item->title }}</h3>
                                </a>
                                <p class="news-excerpt">{{ \App\Support\RichTextSanitizer::toPlainText($item->excerpt ?? $item->content, 80) }}</p>
                                <a href="{{{ route('news.show', ['slug' => $item->slug]) }}}" class="news-read-more">
                                    {{ __('Baca Selengkapnya') }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="col-12">
                        <x-empty-state
                            icon="fa-solid fa-bullhorn"
                            :title="__('Berita Belum Tersedia')"
                            :description="__('Belum ada berita terbaru seputar rumah sakit saat ini. Kami akan segera memperbarui informasi terkini untuk Anda.')"
                            heading-tag="h2"
                        />
                    </div>
                    @endforelse
                </div>

                {{ $newsList->onEachSide(1)->links('components.pagination') }}
            </div>
        </section>

        </main>

        @include('components.footer')
        @vite([
            'resources/js/vendor.js',
            'resources/js/navbar/navbar.js',
            'resources/js/navbar/navbar-dropdown.js'
        ])
        @include('components.json-ld')
    </body>
</html>
