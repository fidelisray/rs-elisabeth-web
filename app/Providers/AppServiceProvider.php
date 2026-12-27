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
     * Kuota per menit per IP untuk setiap fitur publik. Setiap nama punya hitungan sendiri,
     * sehingga memakai satu fitur tidak menghabiskan kuota fitur lain di jaringan yang sama.
     *
     * @var array<string, int>
     */
    public const PUBLIC_RATE_LIMITS = [
        'doctor-profile' => 60,
        'booking' => 60,
        'content-preview' => 60,
        'glossary-search' => 120,
        'crm-leads' => 15,
        'feedback' => 15,
        'questionnaire-igd' => 15,
        'questionnaire-rawat-jalan' => 15,
        'questionnaire-rawat-inap' => 15,
        'dynamic-form-uploads' => 20,
        'dynamic-form-submissions' => 15,
    ];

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

        foreach (self::PUBLIC_RATE_LIMITS as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by($request->ip()));
        }
    }
}
