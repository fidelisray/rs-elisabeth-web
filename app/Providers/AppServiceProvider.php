<?php

namespace App\Providers;

use App\Services\CmsApiService;
use App\Services\DoctorApiService;
use App\Services\FeedbackService;
use App\Services\HospitalApiService;
use App\Services\SiteThemeService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->singleton(DoctorApiService::class, function ($app) {
            return new DoctorApiService;
        });
        $this->app->singleton(FeedbackService::class, function ($app) {
            return new FeedbackService;
        });
        $this->app->singleton(HospitalApiService::class, function ($app) {
            return new HospitalApiService;
        });
        $this->app->scoped(SiteThemeService::class, function ($app) {
            return new SiteThemeService($app->make(CmsApiService::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands((bool) config('database.prohibit_destructive', false));

        // Rate limiter 'api': membatasi jumlah request per menit per IP.
        // Dipakai oleh middleware throttle:api yang aktif pada seluruh route /api/*,
        // termasuk endpoint internal webhook cache invalidation.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
