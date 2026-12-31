<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CMS API Connection Details
    |--------------------------------------------------------------------------
    | Konfigurasi ini digunakan oleh Consumer (Web) untuk menghubungi CMS.
    */
    'base_url' => env('CMS_API_BASE_URL', 'http://127.0.0.1:2302/api/v1'),

    /*
    |--------------------------------------------------------------------------
    | CMS API Credentials (HMAC)
    |--------------------------------------------------------------------------
    | Kredensial untuk melakukan otentikasi HMAC saat melakukan request ke CMS.
    */
    'cons_id' => env('CMS_API_CONSID_WEB', ''),
    'secret_key' => env('CMS_API_SECRET_WEB', ''),
    // Pilihan: both | headers | authorization
    'auth_transport' => strtolower(trim((string) env('CMS_API_AUTH_TRANSPORT', 'both'))),
    'gateway_header_name' => env('CMS_API_GATEWAY_HEADER_NAME'),
    'gateway_header_value' => env('CMS_API_GATEWAY_HEADER_VALUE'),

    /*
    |--------------------------------------------------------------------------
    | CMS API Timeout
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('CMS_API_TIMEOUT', 10),
    'upload_timeout' => (int) env('CMS_API_UPLOAD_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | CMS API Circuit Breaker
    |--------------------------------------------------------------------------
    | Setelah beberapa kali berturut-turut CMS tidak terjangkau, panggilan baca
    | dihentikan sementara agar worker PHP-FPM tidak habis menunggu timeout.
    | Pengiriman formulir pasien tidak terpengaruh.
    */
    'circuit_breaker' => [
        'failure_threshold' => max(1, (int) env('CMS_API_CIRCUIT_THRESHOLD', 3)),
        'cooldown_seconds' => max(5, (int) env('CMS_API_CIRCUIT_COOLDOWN_SECONDS', 30)),
    ],

    /*
    |--------------------------------------------------------------------------
    | CMS API Cache TTL (detik)
    |--------------------------------------------------------------------------
    | Lama penyimpanan respons API CMS di dalam cache, dikelompokkan per modul.
    | Menggunakan pola fallback env() dengan nilai default 600 detik (10 menit).
    | Memberikan fleksibilitas tuning antar-environment (misal: testing lokal)
    | tanpa mengubah kode, sekaligus menjamin keamanan nilai default di production.
    */
    'cache_ttl' => [
        'default' => (int) env('CMS_CACHE_TTL_DEFAULT', 600),
        'news' => (int) env('CMS_CACHE_TTL_NEWS', 600),
        'articles' => (int) env('CMS_CACHE_TTL_ARTICLES', 600),
        'promotions' => (int) env('CMS_CACHE_TTL_PROMOTIONS', 300),
        'facilities' => (int) env('CMS_CACHE_TTL_FACILITIES', 600),
        'room_facilities' => (int) env('CMS_CACHE_TTL_ROOM_FACILITIES', 600),
        'banner_promotions' => (int) env('CMS_CACHE_TTL_BANNER_PROMOTIONS', 600),
        'doctors' => (int) env('CMS_CACHE_TTL_DOCTORS', 600),
        'online_libraries' => (int) env('CMS_CACHE_TTL_ONLINE_LIBRARIES', 600),
        'dynamic_forms' => (int) env('CMS_CACHE_TTL_DYNAMIC_FORMS', 600),
        'dynamic_forms_quota_ttl' => (int) env('CMS_CACHE_TTL_DYNAMIC_FORMS_QUOTA', 60),
        'site_themes' => (int) env('CMS_CACHE_TTL_SITE_THEMES', 600),
        'lead_topics' => (int) env('CMS_CACHE_TTL_LEAD_TOPICS', 600),
        'questionnaires' => (int) env('CMS_CACHE_TTL_QUESTIONNAIRES', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional Legacy Form Slug Mapping
    |--------------------------------------------------------------------------
    | Jika diisi slug formulir dinamis CMS, rute lama (/kritik-dan-saran dan
    | /kuesioner/*) mendelegasikan render & submit ke DynamicFormController.
    */
    'legacy_form_slugs' => [
        'feedback' => env('CMS_LEGACY_SLUG_FEEDBACK') ?: null,
        'igd' => env('CMS_LEGACY_SLUG_IGD') ?: null,
        'rawat-jalan' => env('CMS_LEGACY_SLUG_RAWAT_JALAN') ?: null,
        'rawat-inap' => env('CMS_LEGACY_SLUG_RAWAT_INAP') ?: null,
    ],

    /*
    |--------------------------------------------------------------------------
    | CRM Lead Capture Feature Flag (Global & Per-Source)
    |--------------------------------------------------------------------------
    | Mengendalikan penayangan tombol "Minta Info" dan endpoint /permintaan-informasi
    | secara global maupun per halaman sumber tanpa perlu ubah kode.
    */
    'crm_leads' => [
        'enabled' => filter_var(env('CRM_LEADS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'sources' => array_values(array_filter(array_map(
            static fn (string $source): string => strtolower(trim($source)),
            explode(',', (string) env('CRM_LEADS_SOURCES', 'promotion,facility_service,room_facility,general'))
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | CMS Webhook Cache Invalidation Configuration
    |--------------------------------------------------------------------------
    | Konfigurasi keamanan untuk endpoint internal webhook cache invalidation.
    | CMS mengirim request dengan header X-Cons-ID, X-Timestamp, dan X-Signature.
    */
    'webhook' => [
        'enabled' => filter_var(env('CMS_WEBHOOK_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'cons_id' => env('CMS_WEBHOOK_CONSID', ''),
        'secret_key' => env('CMS_WEBHOOK_SECRET', ''),
        'tolerance_seconds' => (int) env('CMS_WEBHOOK_TOLERANCE', 300), // 5 menit
    ],
];
