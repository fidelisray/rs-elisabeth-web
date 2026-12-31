<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\SiteThemeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveSiteTheme
{
    public function __construct(
        protected SiteThemeService $siteThemeService
    ) {}

    /**
     * Resolusi tema UI aktif sekali per HTTP web request lalu bagikan ke semua view Blade.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->siteThemeService->reset();
        $activeSiteTheme = $this->siteThemeService->resolve($request);
        View::share('activeSiteTheme', $activeSiteTheme);

        return $next($request);
    }
}
