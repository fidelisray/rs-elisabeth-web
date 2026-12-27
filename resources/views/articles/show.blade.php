<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('components.seo-meta', [
            'title' => ($article->title ?? __('Artikel Kesehatan')) . ' - RS St. Elisabeth Semarang',
            'noindex' => $noindex ?? false,
            'seoDescription' => $article->excerpt ?: $article->content,
            'seoImage' => $article->image_url,
            'seoType' => 'article',
            'seoPublishedAt' => $article->effectivePublishedAt(),
            'seoUrls' => \App\Support\LocalizedUrl::forContent('articles.show', $article->slug, $article->alternate_slugs),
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

    @if(!empty($previewMeta))
        @include('components.preview-banner', ['previewMeta' => $previewMeta])
    @endif
    @include('components.navbar')

    <main id="main-content" tabindex="-1">

        @include('components.hero-section', [
            'badgeIcon' => 'fa-solid fa-book-medical',
            'badgeText' => __('Artikel Medis'),
            'title' => $article->title,
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Berita & Artikel'), 'url' => route('articles.index')],
                ['label' => Str::limit($article->title, 30)],
            ],
        ])
        
        <section class="py-5 article-detail-section" style="background: radial-gradient(circle 340px at 85% 10%, rgba(183, 228, 229, 0.35), rgba(183, 228, 229, 0) 70%), linear-gradient(180deg, #ffffff 0%, #eef7fd 100%);">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="article-header text-center">
                            <div class="article-meta justify-content-center">
                                <span><i class="fa-regular fa-calendar me-2"></i> {{ $article->effectivePublishedAt()?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</span>
                                <span><i class="fa-regular fa-folder-open me-2"></i> {{ __('Rumah Sakit St. Elisabeth') }}</span>
                            </div>
                        </div>
                        
                        <img src="{{ $article->image_url ?? Vite::asset('resources/images/hero.webp') }}" class="article-featured-image" alt="{{ $article->title }}">
                        
                        <div class="article-content cms-content">
                            {!! $article->content !!}
                        </div>
                        
                        <div class="mt-5 border-top pt-4 text-center">
                            <a href="{{{ route('articles.index') }}}" class="btn btn-outline-primary px-4 py-2 rounded-pill fw-bold">
                                <i class="fa-solid fa-arrow-left me-2"></i> {{ __('Kembali ke Daftar Artikel') }}
                            </a>
                        </div>
                    </div>
                </div>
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
