<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dynamic Thematic UI Master Configuration
    |--------------------------------------------------------------------------
    | Mengatur perilaku pengambilan tema dinamis dari Headless CMS, daftar
    | preset tema terkurasi yang didukung frontend, serta override pratinjau
    | khusus environment pengembangan (local/testing).
    */
    'cms_enabled' => filter_var(env('THEMATIC_UI_CMS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Local / Testing Force Override
    |--------------------------------------------------------------------------
    | Diabaikan secara ketat pada environment production. Berguna bagi
    | developer dan tim marketing untuk menguji preset secara lokal sebelum
    | sisi CMS diaktifkan. Contoh: THEMATIC_UI_FORCE_THEME=christmas
    */
    'force_theme' => env('THEMATIC_UI_FORCE_THEME') ?: null,

    'allow_query_preview' => env('APP_ENV', 'production') !== 'production',

    'timezone' => 'Asia/Jakarta',

    'default_theme' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Curated Preset Theme Registry
    |--------------------------------------------------------------------------
    | Menambah tema hari besar berikutnya (misal: new_year, lunar_new_year,
    | ramadan, easter, independence, anniversary) cukup dengan mendaftarkan
    | key baru di sini beserta gaya CSS html[data-theme="<key>"] dan ornamen
    | SVG opsional tanpa mengubah middleware, cache, maupun kontrak CMS.
    */
    'presets' => [
        'default' => [
            'label' => 'Default RS St. Elisabeth',
            'features' => [
                'snow_enabled' => false,
                'ornaments_enabled' => false,
                'greeting_modal_enabled' => false,
            ],
            'greeting_modal' => [],
        ],
        'christmas' => [
            'label' => 'Classic Festive Christmas',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'greeting_modal' => [
                'badge_key' => 'Natal & Tahun Baru',
                'title_key' => 'Damai Natal Menyertai Anda dan Keluarga',
                'message_key' => 'Seluruh keluarga besar RS St. Elisabeth Semarang mengucapkan Selamat Hari Natal. Kami tetap siaga melayani dengan kasih untuk kesehatan Anda dan keluarga selama masa liburan.',
                'cta_label_key' => 'Lihat Promo & Layanan Natal',
                'cta_url' => '/promotions',
                'artwork_alt_key' => 'Ucapan Selamat Natal RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
    ],
];
