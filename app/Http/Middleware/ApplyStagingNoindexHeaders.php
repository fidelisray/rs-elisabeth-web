<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyStagingNoindexHeaders
{
    /**
     * Saat APP_NOINDEX=true (misal domain WIP/staging wipsite.rs-elisabeth.com),
     * sematkan header X-Robots-Tag: noindex, nofollow di setiap respons agar
     * mesin pencari tidak mengindeks domain pra-peluncuran.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ((bool) config('app.noindex', false)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
