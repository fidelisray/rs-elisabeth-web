@php
    $state = (string) ($previewMeta['publication_state'] ?? 'draft');
    $module = (string) ($previewMeta['module'] ?? '');
    $previewLocale = strtoupper((string) ($previewMeta['locale'] ?? app()->getLocale()));

    $stateLabel = match ($state) {
        'scheduled' => __('Terjadwal'),
        'published' => __('Tayang'),
        default => __('Draf'),
    };

    $badgeClass = match ($state) {
        'scheduled' => 'bg-info text-dark',
        'published' => 'bg-success text-white',
        default => 'bg-warning text-dark',
    };

    $moduleLabel = match ($module) {
        'news' => __('Berita'),
        'articles' => __('Artikel Kesehatan'),
        'promotions' => __('Promo & Penawaran'),
        'facility_services' => __('Fasilitas & Layanan'),
        'room_facilities' => __('Ruang Perawatan'),
        'site_themes' => __('Tema Situs'),
        default => __('Konten'),
    };

    $pageSwitcher = is_array($previewMeta['page_switcher'] ?? null)
        ? $previewMeta['page_switcher']
        : [];
@endphp
<div role="status" aria-live="polite" style="position: sticky; top: 0; z-index: 1080; background-color: #0f2744; color: #f8fafc; border-bottom: 3px solid #f59e0b;">
    <div class="container py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge {{ $badgeClass }} rounded-pill px-3 py-1 fw-bold">
                <i class="fa-solid fa-eye me-1" aria-hidden="true"></i>
                {{ __('Mode Pratinjau') }}: {{ $stateLabel }}
            </span>
            <span class="fw-semibold text-white">{{ $moduleLabel }} ({{ $previewLocale }})</span>
        </div>
        <span style="color: #cbd5e1;">
            {{ __('Halaman ini hanya untuk tinjauan internal CMS dan tidak terindeks mesin pencari.') }}
        </span>
    </div>
    @if ($module === 'site_themes' && count($pageSwitcher) > 0)
        <div style="border-top: 1px solid rgba(248, 250, 252, 0.14); background-color: rgba(15, 23, 42, 0.35);">
            <nav class="container py-2 d-flex flex-wrap align-items-center gap-2 small" aria-label="{{ __('Pratinjau halaman tema') }}">
                <span class="fw-semibold" style="color: #cbd5e1;">
                    <i class="fa-solid fa-layer-group me-1" aria-hidden="true"></i>
                    {{ __('Tinjau Halaman:') }}
                </span>
                @foreach ($pageSwitcher as $pageItem)
                    @php
                        $isCurrentPage = ! empty($pageItem['active']);
                    @endphp
                    <a
                        href="{{ $pageItem['url'] }}"
                        @if ($isCurrentPage) aria-current="page" @endif
                        class="text-decoration-none rounded-pill px-3 py-1 fw-semibold"
                        style="{{ $isCurrentPage
                            ? 'background-color: #f59e0b; color: #0f172a; border: 1px solid #f59e0b;'
                            : 'background-color: rgba(255, 255, 255, 0.12); color: #f8fafc; border: 1px solid rgba(248, 250, 252, 0.22);' }}"
                    >
                        {{ $pageItem['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    @endif
</div>
