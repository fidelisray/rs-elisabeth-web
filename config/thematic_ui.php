<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dynamic Thematic UI Master Configuration
    |--------------------------------------------------------------------------
    | Controls headless CMS theme resolution, curated preset registry,
    | per-theme Vite stylesheet entries, ambient particle metadata, and
    | local/testing preview overrides.
    */
    'cms_enabled' => filter_var(env('THEMATIC_UI_CMS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Local / Testing Force Override
    |--------------------------------------------------------------------------
    | Ignored strictly in production. Example: THEMATIC_UI_FORCE_THEME=ramadan
    */
    'force_theme' => env('THEMATIC_UI_FORCE_THEME') ?: null,

    'allow_query_preview' => env('APP_ENV', 'production') !== 'production',

    'timezone' => 'Asia/Jakarta',

    'default_theme' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Curated Preset Theme Registry
    |--------------------------------------------------------------------------
    | Each preset maps to its own Vite CSS bundle (0 KB overhead for other
    | themes and 0 KB total when default is active).
    */
    'presets' => [
        'default' => [
            'label' => 'Default RS St. Elisabeth',
            'stylesheet' => null,
            'features' => [
                'snow_enabled' => false,
                'ornaments_enabled' => false,
                'greeting_modal_enabled' => false,
            ],
            'ambient_effect' => [],
            'greeting_modal' => [],
        ],
        'christmas' => [
            'label' => 'Classic Festive Christmas',
            'stylesheet' => 'resources/css/themes/theme-christmas.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-regular fa-snowflake',
                'label_pause_key' => 'Jeda efek salju',
                'label_play_key' => 'Aktifkan efek salju',
                'text_pause_key' => 'Efek Salju',
                'text_play_key' => 'Salju Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Natal & Tahun Baru',
                'title_key' => 'Damai Natal Menyertai Anda dan Keluarga',
                'message_key' => 'Seluruh keluarga besar RS St. Elisabeth Semarang mengucapkan Selamat Hari Natal. Kami tetap siaga melayani dengan kasih untuk kesehatan Anda dan keluarga selama masa liburan.',
                'artwork_alt_key' => 'Ucapan Selamat Natal RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
        'new_year' => [
            'label' => 'Tahun Baru',
            'stylesheet' => 'resources/css/themes/theme-new-year.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-solid fa-star',
                'label_pause_key' => 'Jeda efek kilau',
                'label_play_key' => 'Aktifkan efek kilau',
                'text_pause_key' => 'Efek Kilau',
                'text_play_key' => 'Kilau Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Selamat Tahun Baru',
                'title_key' => 'Menyambut Tahun Baru dengan Kesehatan dan Harapan',
                'message_key' => 'Keluarga besar RS St. Elisabeth Semarang mengucapkan Selamat Tahun Baru. Semoga kesehatan, ketenangan, dan kebaikan menyertai Anda dan keluarga sepanjang tahun ini.',
                'artwork_alt_key' => 'Ucapan Selamat Tahun Baru RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
        'lunar_new_year' => [
            'label' => 'Tahun Baru Imlek',
            'stylesheet' => 'resources/css/themes/theme-lunar-new-year.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-solid fa-sun',
                'label_pause_key' => 'Jeda efek lampion',
                'label_play_key' => 'Aktifkan efek lampion',
                'text_pause_key' => 'Efek Lampion',
                'text_play_key' => 'Lampion Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Tahun Baru Imlek',
                'title_key' => 'Gong Xi Fa Cai, Sehat dan Sejahtera Bersama',
                'message_key' => 'RS St. Elisabeth Semarang mengucapkan Selamat Tahun Baru Imlek. Semoga tahun baru ini membawa kesehatan, kedamaian, dan keberkahan bagi Anda beserta keluarga.',
                'artwork_alt_key' => 'Ucapan Selamat Tahun Baru Imlek RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
        'ramadan' => [
            'label' => 'Ramadan & Idulfitri',
            'stylesheet' => 'resources/css/themes/theme-ramadan.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-regular fa-moon',
                'label_pause_key' => 'Jeda efek lentera',
                'label_play_key' => 'Aktifkan efek lentera',
                'text_pause_key' => 'Efek Lentera',
                'text_play_key' => 'Lentera Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Ramadan & Idulfitri',
                'title_key' => 'Salam Hangat di Bulan Penuh Berkah',
                'message_key' => 'Keluarga besar RS St. Elisabeth Semarang mengucapkan selamat menunaikan ibadah Ramadan dan menyambut Idulfitri. Kami siap mendampingi kesehatan Anda dan keluarga dengan pelayanan yang tulus.',
                'artwork_alt_key' => 'Ucapan Ramadan dan Idulfitri RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
        'easter' => [
            'label' => 'Paskah',
            'stylesheet' => 'resources/css/themes/theme-easter.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-solid fa-seedling',
                'label_pause_key' => 'Jeda efek fajar',
                'label_play_key' => 'Aktifkan efek fajar',
                'text_pause_key' => 'Efek Fajar',
                'text_play_key' => 'Fajar Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Selamat Paskah',
                'title_key' => 'Damai dan Pengharapan Paskah bagi Anda',
                'message_key' => 'Seluruh keluarga besar RS St. Elisabeth Semarang mengucapkan Selamat Hari Paskah. Kiranya terang, pemulihan, dan sukacita senantiasa menyertai Anda dan keluarga.',
                'artwork_alt_key' => 'Ucapan Selamat Paskah RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
        'independence' => [
            'label' => 'Hari Kemerdekaan RI',
            'stylesheet' => 'resources/css/themes/theme-independence.css',
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'ambient_effect' => [
                'icon' => 'fa-solid fa-flag',
                'label_pause_key' => 'Jeda efek perayaan',
                'label_play_key' => 'Aktifkan efek perayaan',
                'text_pause_key' => 'Efek Perayaan',
                'text_play_key' => 'Perayaan Dijeda',
            ],
            'greeting_modal' => [
                'badge_key' => 'Dirgahayu Republik Indonesia',
                'title_key' => 'Dirgahayu Kemerdekaan Republik Indonesia',
                'message_key' => 'RS St. Elisabeth Semarang mengucapkan Selamat Hari Kemerdekaan Republik Indonesia. Mari terus melangkah bersama mewujudkan masyarakat yang sehat dan saling peduli.',
                'artwork_alt_key' => 'Ucapan Dirgahayu Kemerdekaan RI RS St. Elisabeth Semarang',
                'frequency_hours' => 24,
            ],
        ],
    ],
];
