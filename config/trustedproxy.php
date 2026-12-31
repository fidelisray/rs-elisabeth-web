<?php

$rawProxies = env('TRUSTED_PROXIES');

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    | Kosongkan (null) bila aplikasi diakses langsung tanpa reverse proxy.
    | Isi daftar IP/CIDR proxy (OpenResty/LiteSpeed/Cloudflare) dipisah koma
    | atau '*' bila seluruh trafik dijamin melewati proxy terpercaya.
    */
    'proxies' => is_string($rawProxies) && trim($rawProxies) !== ''
        ? trim($rawProxies)
        : null,

    /*
    |--------------------------------------------------------------------------
    | Host-Aware HTTPS Enforcement
    |--------------------------------------------------------------------------
    | Aktifkan (true) di produksi di belakang reverse proxy HTTPS agar domain
    | publik selalu memakai HTTPS dan cookie Secure, sementara akses uji
    | loopback/IP LAN lokal tetap berjalan tanpa error CSRF 419.
    */
    'force_https' => filter_var(env('APP_FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN),
];
