<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class Localization
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $queryLocale = $request->query('lang');

        if (is_string($queryLocale) && in_array($queryLocale, ['en', 'id'], true)) {
            App::setLocale($queryLocale);

            // Pada halaman pratinjau (/preview), terapkan locale khusus untuk request tersebut
            // agar tidak mengubah bahasa sesi pengguna secara diam-diam.
            if (! $request->is('preview')) {
                Session::put('locale', $queryLocale);
            }

            return $next($request);
        }

        $locale = Session::get('locale');

        // Validasi nilai locale agar hanya menerima bahasa yang memang
        // didukung (mencegah __() gagal menemukan file & getLocale() menampilkan
        // kode yang tidak valid bila session berisi nilai di luar daftar).
        if (is_string($locale) && in_array($locale, ['en', 'id'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
