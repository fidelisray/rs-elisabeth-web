<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Routing\Router;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class StagingHardeningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'cache.default' => 'array',
            'thematic_ui.cms_enabled' => false,
            'thematic_ui.force_theme' => null,
        ]);
    }

    public function test_debug_doctor_test_api_route_is_no_longer_exposed(): void
    {
        $response = $this->get('/dokter/test-api');

        $response->assertNotFound();
    }

    public function test_public_feedback_and_questionnaire_post_routes_enforce_throttle_middleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);

        $protectedRouteNames = [
            'feedback.store' => 'throttle:feedback',
            'questionnaire.igd.store' => 'throttle:questionnaire-igd',
            'questionnaire.rawat-jalan.store' => 'throttle:questionnaire-rawat-jalan',
            'questionnaire.rawat-inap.store' => 'throttle:questionnaire-rawat-inap',
        ];

        foreach ($protectedRouteNames as $routeName => $limiter) {
            $route = $router->getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} should exist.");
            $this->assertContains($limiter, $route->gatherMiddleware(), "Route {$routeName} must enforce {$limiter}.");
        }

        Http::preventStrayRequests();

        for ($attempt = 1; $attempt <= 15; $attempt++) {
            $response = $this->post('/kritik-dan-saran', []);
            $response->assertStatus(302);
        }

        $throttled = $this->post('/kritik-dan-saran', []);
        $throttled->assertStatus(429);
    }

    public function test_missing_route_renders_branded_404_error_page_in_indonesian_and_english(): void
    {
        $idResponse = $this->get('/halaman-tidak-ditemukan-uji-staging');

        $idResponse->assertNotFound()
            ->assertSee('RS St. Elisabeth Semarang')
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Kode Status 404', false)
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('(024) 8310076');

        Http::preventStrayRequests();
        Http::fake([
            '*/forms/MissingFormToken20261224*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $enResponse = $this->withSession(['locale' => 'en'])
            ->get('/forms/MissingFormToken20261224');

        $enResponse->assertNotFound()
            ->assertSee('RS St. Elisabeth Semarang')
            ->assertSee('Status Code 404', false)
            ->assertSee('Page Not Found');
    }

    public function test_custom_error_views_render_standalone_without_database_or_cms_dependencies(): void
    {
        Http::preventStrayRequests();

        $views = [
            'errors.404' => '404',
            'errors.419' => '419',
            'errors.429' => '429',
            'errors.500' => '500',
            'errors.503' => '503',
        ];

        foreach ($views as $viewName => $code) {
            $html = view($viewName)->render();

            $this->assertStringContainsString('RS St. Elisabeth Semarang', $html);
            $this->assertStringContainsString('noindex, nofollow', $html);
            $this->assertStringContainsString($code, $html);
            $this->assertStringNotContainsString('@vite', $html);
        }
    }

    public function test_expired_form_page_links_back_to_the_form_instead_of_resubmitting_it(): void
    {
        Route::post('/_uji/sesi-kedaluwarsa', fn () => throw new TokenMismatchException);

        $this->withHeader('Referer', url('/kritik-dan-saran'))
            ->post('/_uji/sesi-kedaluwarsa')
            ->assertStatus(419)
            ->assertSee('<a href="'.url('/kritik-dan-saran').'" class="error-btn error-btn-primary">', false);

        $this->withHeader('Referer', 'https://situs-lain.example/jebakan')
            ->post('/_uji/sesi-kedaluwarsa')
            ->assertStatus(419)
            ->assertDontSee('situs-lain.example');
    }

    public function test_api_500_exception_handler_uses_config_app_debug_safely(): void
    {
        Route::get('/api/_staging_test_boom', static function (): never {
            throw new RuntimeException('INTERNAL_DIAGNOSTIC_DETAIL');
        });

        config(['app.debug' => false]);
        $prodResponse = $this->getJson('/api/_staging_test_boom');

        $prodResponse->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'status_code' => 500,
                'message' => 'Internal server error.',
                'errors' => 'An unexpected error occurred.',
            ]);

        config(['app.debug' => true]);
        $debugResponse = $this->getJson('/api/_staging_test_boom');

        $debugResponse->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'status_code' => 500,
                'message' => 'Internal server error.',
                'errors' => 'INTERNAL_DIAGNOSTIC_DETAIL',
            ]);
    }

    public function test_docker_nginx_and_php_upload_limits_cover_dynamic_form_10mb_contract(): void
    {
        $nginxConf = file_get_contents(base_path('docker/nginx/app.conf'));
        $dockerfile = file_get_contents(base_path('Dockerfile'));

        $this->assertIsString($nginxConf);
        $this->assertIsString($dockerfile);

        $this->assertStringContainsString('client_max_body_size 16M;', $nginxConf);
        $this->assertStringContainsString('resolver 127.0.0.11 valid=5s ipv6=off;', $nginxConf);
        $this->assertStringContainsString('fastcgi_pass $web_fpm;', $nginxConf);

        $this->assertStringContainsString('upload_max_filesize = 16M', $dockerfile);
        $this->assertStringContainsString('post_max_size = 16M', $dockerfile);
    }
}
