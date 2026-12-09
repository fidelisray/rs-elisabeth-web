<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ ($activeSiteTheme ?? null)?->themeKey ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.seo-meta', ['title' => __('Informasi Pelanggan') . ' - RS St. Elisabeth Semarang'])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    @vite([
        'resources/css/footer.css',
        'resources/js/components/back-to-top.js',
        'resources/css/style.css',
        'resources/css/btn-accent.css',
        'resources/css/navbar-dropdown.css',
        'resources/css/top-bar.css',
        'resources/css/search-and-quick-access.css',
        'resources/css/customer-information.css'
    ])
</head>
<body>

    @if (!empty($previewMeta['is_preview']))
        @include('components.preview-banner', ['previewMeta' => $previewMeta])
    @endif

    @include('components.navbar')

<main>
        @include('components.hero-section', [
            'badgeIcon' => 'fa-solid fa-circle-info',
            'badgeText' => __('Panduan Pasien & Pengunjung'),
            'title' => __('Informasi Pelanggan'),
            'breadcrumbs' => [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Informasi Pelanggan')],
            ],
        ])

        <section id="customer-info" class="py-5" style="background: radial-gradient(circle 340px at 10% 15%, rgba(183, 228, 229, 0.45), rgba(183, 228, 229, 0) 70%), linear-gradient(180deg, #ffffff 0%, #eef7fd 55%, #f8fafc 100%);">
            <div class="container">
                <!-- JAM KUNJUNGAN PASIEN -->
                <div class="section-title text-center mb-5">
                    <h2 class="fw-bold">{{ __('Jam Kunjungan Pasien') }}</h2>
                    <div class="divider"></div>
                    <p class="text-muted mt-3">{{ __('Untuk menjaga ketenangan dan kenyamanan pasien, kami mohon Anda dapat melakukan kunjungan sesuai dengan ketentuan berikut:') }}</p>
                </div>
                
                <div class="row g-4 justify-content-center mb-5">
                    <!-- Senin - Sabtu -->
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm rounded-4 h-100 p-4 text-center bg-white">
                            <div class="icon-circle mx-auto mb-3 text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; background-color: #008fd7;">
                                <i class="fa-solid fa-calendar-day fs-3"></i>
                            </div>
                            <h4 class="fw-bold mb-4">{{ __('Senin – Sabtu') }}</h4>
                            <div class="d-flex justify-content-between align-items-center px-4 mb-2">
                                <span class="text-muted"><i class="fa-regular fa-sun text-warning me-2"></i> {{ __('Pagi') }}</span>
                                <span class="fw-medium">09.30 – 11.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center px-4">
                                <span class="text-muted"><i class="fa-solid fa-cloud-sun text-info me-2"></i> {{ __('Sore') }}</span>
                                <span class="fw-medium">17.00 – 18.30</span>
                            </div>
                        </div>
                    </div>
                    <!-- Minggu & Hari Libur -->
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm rounded-4 h-100 p-4 text-center bg-white">
                            <div class="icon-circle mx-auto mb-3 text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; background-color: #008fd7;">
                                <i class="fa-regular fa-calendar-check fs-3"></i>
                            </div>
                            <h4 class="fw-bold mb-4">{{ __('Minggu & Hari Libur') }}</h4>
                            <div class="d-flex justify-content-between align-items-center px-4 mb-2">
                                <span class="text-muted"><i class="fa-regular fa-sun text-warning me-2"></i> {{ __('Pagi') }}</span>
                                <span class="fw-medium">09.30 – 11.30</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center px-4">
                                <span class="text-muted"><i class="fa-solid fa-cloud-sun text-info me-2"></i> {{ __('Sore') }}</span>
                                <span class="fw-medium">16.30 – 18.30</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KETENTUAN PENGUNJUNG -->
                <div class="section-title text-center mb-5 mt-5">
                    <h2 class="fw-bold">{{ __('Ketentuan Pengunjung') }}</h2>
                    <div class="divider"></div>
                </div>

                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="card border-0 shadow-sm rounded-4 p-2 mb-3 bg-white">
                            <div class="card-body d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-4 flex-shrink-0" style="width: 50px; height: 50px;">
                                    <i class="fa-solid fa-heart-pulse fs-5"></i>
                                </div>
                                <p class="mb-0 text-muted">{!! __('Demi Kesehatan Anda, kami menyarankan untuk :strong terlebih dahulu apabila kondisi badan sedang tidak fit.', ['strong' => '<strong>' . __('tidak melakukan kunjungan') . '</strong>']) !!}</p>
                            </div>
                        </div>
                        <div class="card border-0 shadow-sm rounded-4 p-2 mb-3 bg-white">
                            <div class="card-body d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-4 flex-shrink-0" style="width: 50px; height: 50px;">
                                    <i class="fa-solid fa-volume-xmark fs-5"></i>
                                </div>
                                <p class="mb-0 text-muted">{!! __('Mohon untuk :strong1 dan berkunjung secara bergantian (:strong2 untuk tiap pasien).', ['strong1' => '<strong>' . __('tidak berbicara keras') . '</strong>', 'strong2' => '<strong>' . __('maksimal 2 pengunjung') . '</strong>']) !!}</p>
                            </div>
                        </div>
                        <div class="card border-0 shadow-sm rounded-4 p-2 mb-4 bg-white">
                            <div class="card-body d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-4 flex-shrink-0" style="width: 50px; height: 50px;">
                                    <i class="fa-solid fa-child-reaching fs-5"></i>
                                </div>
                                <p class="mb-0 text-muted">{!! __('Anak-anak :strong tidak diizinkan berkunjung.', ['strong' => '<strong>' . __('di bawah usia 12 tahun') . '</strong>']) !!}</p>
                            </div>
                        </div>
                        <div class="text-center mt-5 text-muted fst-italic">
                            <p>{{ __('Terima kasih atas kesediaan Anda dalam membantu kami menjaga ketenangan dan kenyamanan pasien selama di rawat di Rumah Sakit St. Elisabeth Semarang.') }}</p>
                        </div>
                    </div>
                </div>

                <!-- PERMINTAAN INFORMASI / HUBUNGI KAMI -->
                @php
                    $crmLeadEnabled = \App\Support\CrmLeadFeature::isSourceEnabled('general');
                @endphp
                <div class="row justify-content-center mt-5">
                    <div class="col-md-10">
                        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center">
                            <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: rgba(2, 97, 153, 0.1); color: #026199;">
                                <i class="fa-regular fa-envelope-open fs-4" aria-hidden="true"></i>
                            </div>
                            <h3 class="h4 fw-bold mb-2" style="color: #0f2744;">{{ __('Butuh Informasi Lebih Lanjut?') }}</h3>
                            <p class="text-muted mb-4 mx-auto" style="max-width: 580px;">
                                {{ __('Kirimkan pertanyaan Anda terkait layanan, jadwal, maupun persiapan kunjungan agar tim layanan pelanggan kami dapat menghubungi Anda kembali.') }}
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                {{-- [TEMP HIDDEN: CRM Leads]
                                @if ($crmLeadEnabled)
                                    <button
                                        type="button"
                                        class="btn btn-primary rounded-pill px-4 py-2 fw-bold"
                                        data-crm-lead-trigger
                                        data-lead-source-type="general"
                                        data-lead-source-id=""
                                        data-lead-context-title="{{ __('Permintaan Informasi Umum') }}"
                                    >
                                        <i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i> {{ __('Kirim Permintaan Informasi') }}
                                    </button>
                                @endif
                                --}}
                                <a href="https://wa.me/{{ config('services.whatsapp.number') }}" target="_blank" rel="noopener" class="btn btn-outline-success rounded-pill px-4 py-2 fw-semibold">
                                    <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i> {{ __('Hubungi via WhatsApp') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LOKASI RUMAH SAKIT -->
                <div class="section-title text-center mb-4 mt-5">
                    <h2 class="fw-bold">{{ __('Lokasi Rumah Sakit') }}</h2>
                    <div class="divider"></div>
                </div>

                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="ratio ratio-16x9 rounded-4 overflow-hidden shadow-sm">
                            <iframe
                                src="https://www.google.com/maps?q=Rumah+Sakit+St.+Elisabeth+Semarang&output=embed"
                                title="{{ __('Lokasi Rumah Sakit St. Elisabeth Semarang') }}"
                                style="border: 0;"
                                allowfullscreen
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- [TEMP HIDDEN: CRM Leads]
    @if ($crmLeadEnabled)
        @include('components.crm-lead-modal', ['leadTopics' => $leadTopics ?? []])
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
        ];
    @endphp
    {{-- [TEMP HIDDEN: CRM Leads]
    @php
        if ($crmLeadEnabled) {
            $pageScripts[] = 'resources/js/components/crm-lead-modal.js';
        }
    @endphp
    --}}
    @vite($pageScripts)
    @include('components.json-ld')
    </body>
</html>
