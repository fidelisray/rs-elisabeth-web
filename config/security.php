<?php

return [
    'csp' => [
        // off | report-only | enforce. Mulai dari report-only: pelanggaran hanya dicatat browser, tidak diblokir.
        'mode' => env('CSP_MODE', 'report-only'),

        // Opsional: alamat penerima laporan pelanggaran CSP dari browser pengunjung.
        'report_uri' => env('CSP_REPORT_URI'),
    ],

    // Detik browser wajib memakai HTTPS setelah kunjungan pertama; 0 mematikan. Naikkan bertahap (mis. 31536000)
    // karena nilai yang sudah diterima browser tidak bisa ditarik kembali sebelum habis.
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 86400),
];
