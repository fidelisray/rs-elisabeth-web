<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageHeading = $module === 'promotions'
            ? ($promotion?->title ?: __('Pratinjau Promo'))
            : ($facility?->name ?: __('Pratinjau Fasilitas & Layanan'));
    @endphp
    @include('components.seo-meta', [
        'title' => __('Mode Pratinjau') . ': ' . $pageHeading . ' - RS St. Elisabeth Semarang',
        'noindex' => true,
    ])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    @vite([
        'resources/css/footer.css',
        'resources/js/components/back-to-top.js',
        'resources/css/style.css',
        'resources/css/btn-accent.css',
        'resources/css/hero.css',
        'resources/css/navbar-dropdown.css',
        'resources/css/top-bar.css',
        'resources/css/search-and-quick-access.css',
    ])
</head>
<body>

    @include('components.preview-banner', ['previewMeta' => $previewMeta])
    @include('components.navbar')

    <main>
        @if($module === 'promotions' && $promotion)
            @php
                $imgSrc = !empty($promotion->image_url) ? $promotion->image_url : asset('images/placeholder.jpg');
                $waText = __('Halo, saya ingin memesan promo :title', ['title' => $promotion->title]);
            @endphp
            @include('components.hero-section', [
                'badgeIcon' => 'fa-solid fa-tag',
                'badgeText' => __('Penawaran & Promo'),
                'title' => $promotion->title,
                'breadcrumbs' => [
                    ['label' => __('Beranda'), 'url' => url('/')],
                    ['label' => __('Promo dan Penawaran'), 'url' => route('promotions.index')],
                    ['label' => Str::limit($promotion->title, 40)],
                ],
            ])

            <section class="py-5" style="background: linear-gradient(180deg, #ffffff 0%, #ecf4fb 100%);">
                <div class="container">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div class="row g-0">
                            <div class="col-lg-5 bg-light d-flex align-items-center justify-content-center p-4">
                                <img src="{{ $imgSrc }}" alt="{{ $promotion->title }}" class="img-fluid rounded-3" style="max-height: 460px; object-fit: contain;">
                            </div>
                            <div class="col-lg-7 p-4 p-md-5 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @if($promotion->is_featured)
                                        <span class="badge rounded-pill px-3 py-1 fw-bold" style="background-color: #FEF3C7; color: #92400E;">
                                            {{ __('PROMO UNGGULAN') }}
                                        </span>
                                    @endif
                                    @if($promotion->category_name)
                                        <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background-color: #EFF6FF; color: #0B5FA5;">
                                            {{ $promotion->category_name }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="fw-bold mb-3" style="color: var(--primary-color, #026199);">{{ $promotion->title }}</h2>

                                @if(!empty($promotion->start_date) || !empty($promotion->end_date))
                                    <div class="d-flex flex-wrap gap-2 mb-4 small text-muted">
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                                            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>
                                            {{ __('Periode Promo') }}:
                                            {{ $promotion->start_date ? \Illuminate\Support\Carbon::parse($promotion->start_date)->translatedFormat('d F Y') : '-' }}
                                            -
                                            {{ $promotion->end_date ? \Illuminate\Support\Carbon::parse($promotion->end_date)->translatedFormat('d F Y') : '-' }}
                                        </span>
                                    </div>
                                @endif

                                @if(!empty($promotion->excerpt))
                                    <p class="lead text-secondary mb-3">{{ $promotion->excerpt }}</p>
                                @endif

                                @if(count($promotion->price_items) > 0)
                                    <div class="row g-3 py-3 my-3 border-top border-bottom">
                                        @foreach($promotion->price_items as $item)
                                            <div class="col-sm-4">
                                                <div class="small text-muted">{{ $item['label'] }}</div>
                                                <div class="fw-bold" style="color: #0B5FA5;">{{ $item['price'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="text-secondary lh-lg mb-4">
                                    {!! $promotion->description !!}
                                </div>

                                <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2">
                                    <a href="{{ $promotion->whatsappUrl() }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill px-4 py-2 fw-bold">
                                        <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i> {{ __('Pesan Sekarang') }}
                                    </a>
                                    <a href="{{ route('promotions.index') }}" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold">
                                        <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i> {{ __('Lihat Daftar Promo') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @elseif($module === 'facility_services' && $facility)
            @php
                $imgSrc = !empty($facility->image_url) ? $facility->image_url : asset('images/placeholder.jpg');
            @endphp
            @include('components.hero-section', [
                'badgeIcon' => 'fa-solid fa-hospital',
                'badgeText' => __('Fasilitas & Layanan Unggulan'),
                'title' => $facility->name,
                'breadcrumbs' => [
                    ['label' => __('Beranda'), 'url' => url('/')],
                    ['label' => __('Fasilitas & Layanan'), 'url' => route('facilities.index')],
                    ['label' => Str::limit($facility->name, 40)],
                ],
            ])

            <section class="py-5" style="background: linear-gradient(180deg, #ffffff 0%, #eef7fd 100%);">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            <article class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                                <img src="{{ $imgSrc }}" alt="{{ $facility->name }}" class="w-100" style="max-height: 420px; object-fit: cover;">
                                <div class="card-body p-4 p-md-5">
                                    @if(!empty($facility->category))
                                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 mb-3 fw-semibold">
                                            {{ $facility->category }}
                                        </span>
                                    @endif

                                    <h2 class="fw-bold mb-3" style="color: var(--primary-color, #026199);">{{ $facility->name }}</h2>

                                    @if(!empty($facility->short_description))
                                        <p class="lead text-secondary mb-4">{{ $facility->short_description }}</p>
                                    @endif

                                    <div class="text-secondary lh-lg mb-4">
                                        {!! $facility->description !!}
                                    </div>

                                    @if(!empty($facility->highlights) && is_array($facility->highlights))
                                        <div class="d-flex flex-wrap gap-2 mb-4">
                                            @foreach($facility->highlights as $highlight)
                                                @php
                                                    $highlightLabel = is_array($highlight) ? ($highlight['name'] ?? '') : $highlight;
                                                @endphp
                                                @if(!empty($highlightLabel))
                                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-normal">
                                                        <i class="fa-solid fa-circle-check text-primary me-1" aria-hidden="true"></i>
                                                        {{ $highlightLabel }}
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="pt-3 border-top d-flex flex-wrap gap-2">
                                        @php
                                            $previewFacilityWaUrl = $facility->officialWhatsappUrl();
                                        @endphp
                                        @if($previewFacilityWaUrl !== null)
                                            <a href="{{ $previewFacilityWaUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success rounded-pill px-4 py-2 fw-bold">
                                                <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i> {{ trim((string) $facility->wa_link_text) !== '' ? $facility->wa_link_text : __('Hubungi Kami') }}
                                            </a>
                                        @endif
                                        @if($facility->has_appointment_cta)
                                            <a href="https://regonline.rs-elisabeth.com" target="_blank" rel="noopener" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold">
                                                <i class="fa-regular fa-calendar-check me-2" aria-hidden="true"></i> {{ __('Buat Janji') }}
                                            </a>
                                        @endif
                                        <a href="{{ route('facilities.index') }}" class="btn btn-light rounded-pill px-4 py-2 fw-semibold">
                                            <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i> {{ __('Kembali ke Fasilitas') }}
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('components.footer')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="https://kit.fontawesome.com/726e331ad1.js" crossorigin="anonymous"></script>
    @vite([
        'resources/js/navbar/navbar.js',
        'resources/js/navbar/navbar-dropdown.js',
    ])
</body>
</html>
