<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Content-Security-Policy dan HSTS. Header keamanan statis lain dipasang oleh nginx / .htaccess;
 * keduanya di sini karena membutuhkan nonce per respons dan status HTTPS di belakang proxy.
 */
class ApplySecurityHeaders
{
    private const CSP_HEADERS = [
        'enforce' => 'Content-Security-Policy',
        'report-only' => 'Content-Security-Policy-Report-Only',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cspHeader = self::CSP_HEADERS[config('security.csp.mode')] ?? null;

        // Server pengembangan Vite memuat skrip dan websocket dari port lain.
        if ($cspHeader !== null && Vite::isRunningHot()) {
            $cspHeader = null;
        }

        // Harus dibuat sebelum view dirender agar tag @vite dan skrip inline memakai nonce yang sama.
        $nonce = $cspHeader !== null ? Vite::useCspNonce() : null;

        $response = $next($request);

        if ($cspHeader !== null && $this->isHtml($response)) {
            $response->headers->set($cspHeader, $this->policy((string) $nonce, $request->isSecure()));
        }

        $hstsMaxAge = (int) config('security.hsts_max_age');
        if ($hstsMaxAge > 0 && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', "max-age={$hstsMaxAge}");
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        return str_starts_with(strtolower((string) $response->headers->get('Content-Type')), 'text/html');
    }

    private function policy(string $nonce, bool $isSecure): string
    {
        // Gambar dan video konten berasal dari penyimpanan CMS; di lingkungan lokal alamatnya masih http.
        $mediaSources = $isSecure ? 'https:' : 'https: http:';

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            // Booking dikirim ke situs ini lalu dialihkan ke RegOnline; browser memeriksa kedua tujuan.
            trim("form-action 'self' ".$this->origin((string) config('services.regonline.base_url'))),
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob: {$mediaSources}",
            "media-src 'self' {$mediaSources}",
            "connect-src 'self'",
            // Selaraskan dengan RichTextSanitizer::CONTENT_EMBED_PATTERN.
            "frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube.com https://youtube.com https://www.youtube-nocookie.com https://youtube-nocookie.com https://player.vimeo.com",
        ];

        $reportUri = trim((string) config('security.csp.report_uri'));
        if ($reportUri !== '') {
            $directives[] = "report-uri {$reportUri}";
        }

        return implode('; ', $directives);
    }

    private function origin(string $url): string
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        return "{$parts['scheme']}://{$parts['host']}".(isset($parts['port']) ? ":{$parts['port']}" : '');
    }
}
