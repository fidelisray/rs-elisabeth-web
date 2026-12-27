<?php

use App\Console\Commands\RefreshGlossaryCache;
use App\Exceptions\CmsApiException;
use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\ApplyStagingNoindexHeaders;
use App\Http\Middleware\Localization;
use App\Http\Middleware\ResolveSiteTheme;
use App\Http\Middleware\SynchronizeForwardedHttps;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Selaraskan dengan standar Supervisi-Keperawatan: abaikan X-Forwarded-Port agar port internal :2301 tidak bocor.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_PREFIX,
        );

        $middleware->append([
            SynchronizeForwardedHttps::class,
            ApplyStagingNoindexHeaders::class,
            ApplySecurityHeaders::class,
        ]);

        $middleware->web(append: [
            Localization::class,
            ResolveSiteTheme::class,
        ]);

        // Aktifkan rate limiter bawaan 'api' pada seluruh endpoint API (/api/*).
        // Limiter 'api' didefinisikan via RateLimiter::for('api', ...) di AppServiceProvider.
        // Ini juga melindungi endpoint internal webhook dari penyalahgunaan (DoS/brute-force).
        $middleware->throttleApi('api');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Gangguan CMS bersifat sementara. 503 membuat mesin pencari mencoba lagi, sedangkan 404
        // menghapus halaman dari hasil pencarian. Rinciannya sudah dicatat oleh CmsApiService.
        $exceptions->map(CmsApiException::class, fn (CmsApiException $e): ServiceUnavailableHttpException => new ServiceUnavailableHttpException(60, $e->getMessage(), $e));

        // Pastikan semua error pada request API (/api/*) selalu dikembalikan
        // dalam format JSON yang konsisten, bukan halaman HTML error bawaan Laravel.
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                if ($e instanceof ModelNotFoundException) {
                    return response()->json([
                        'success' => false,
                        'status_code' => 404,
                        'message' => 'Resource not found.',
                        'errors' => null,
                    ], 404);
                }

                if ($e instanceof NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'status_code' => 404,
                        'message' => 'Endpoint not found.',
                        'errors' => null,
                    ], 404);
                }

                if ($e instanceof ValidationException) {
                    return response()->json([
                        'success' => false,
                        'status_code' => 422,
                        'message' => 'The given data was invalid.',
                        'errors' => $e->errors(),
                    ], 422);
                }

                // Error HTTP lain (405, 429, 403, dst.) mempertahankan status dan header aslinya,
                // agar CMS tahu kapan boleh mengirim ulang webhook (Retry-After).
                if ($e instanceof HttpExceptionInterface) {
                    $status = $e->getStatusCode();

                    return response()->json([
                        'success' => false,
                        'status_code' => $status,
                        'message' => Response::$statusTexts[$status] ?? 'Request failed.',
                        'errors' => null,
                    ], $status, $e->getHeaders());
                }

                // Catch-all handler for 500 Internal Server Error
                return response()->json([
                    'success' => false,
                    'status_code' => 500,
                    'message' => 'Internal server error.',
                    'errors' => config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
                ], 500);
            }
        });
    })
    ->withCommands([
        RefreshGlossaryCache::class,
    ])->create();
