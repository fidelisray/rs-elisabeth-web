@php
    $pageDescription = __('Kumpulan artikel kesehatan, tips medis, dan info penyakit dari dokter Rumah Sakit St. Elisabeth Semarang.');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('components.seo-meta', [
            'title' => __('Artikel Kesehatan - RS St. Elisabeth Semarang'),
            'seoDescription' => $pageDescription,
            'seoUrls' => \App\Support\LocalizedUrl::forPage($articlesList->currentPage() > 1 ? route('articles.index', ['page' => $articlesList->currentPage()]) : route('articles.index')),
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
            'badgeIcon' => 'fa-solid fa-book-medical',
            'badgeText' => __('Edukasi & Tips Kesehatan'),
            'title' => __('Artikel Kesehatan'),
            'subtitle' => $pageDescription,
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Artikel')],
            ],
        ])
        
        <section class="news-section">
            <div class="container">
                <div class="row g-4">
                    @forelse($articlesList as $item)
                    <div class="col-md-6 col-lg-4">
                        <div class="news-card">
                            <div class="news-card-img-wrapper">
                                <a href="{{{ route('articles.show', ['slug' => $item->slug]) }}}">
                                    <img src="{{ $item->image_url ?? Vite::asset('resources/images/hero-960.webp') }}" class="news-card-img" alt="{{ $item->title }}">
                                </a>
                            </div>
                            <div class="news-card-body">
                                <div class="news-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    {{ $item->effectivePublishedAt()?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}
                                </div>
                                <a href="{{{ route('articles.show', ['slug' => $item->slug]) }}}">
                                    <h3 class="news-title">{{ $item->title }}</h3>
                                </a>
                                <p class="news-excerpt">{{ \App\Support\RichTextSanitizer::toPlainText($item->excerpt ?? $item->content, 80) }}</p>
                                <a href="{{{ route('articles.show', ['slug' => $item->slug]) }}}" class="news-read-more">
                                    {{ __('Baca Selengkapnya') }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="col-12">
                        <x-empty-state
                            icon="fa-solid fa-newspaper"
                            :title="__('Artikel Belum Tersedia')"
                            :description="__('Kami sedang menyiapkan artikel kesehatan terbaru untuk Anda. Silakan nantikan informasi bermanfaat selanjutnya.')"
                            heading-tag="h2"
                        />
                    </div>
                    @endforelse
                </div>

                {{ $articlesList->onEachSide(1)->links('components.pagination') }}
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
