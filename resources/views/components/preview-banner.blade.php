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
</div>
