<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RateLimitAndApiErrorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();
        config(['cache.default' => 'array', 'thematic_ui.cms_enabled' => false]);
    }

    public function test_searching_the_glossary_does_not_use_up_the_feedback_quota(): void
    {
        foreach (range(1, 20) as $ignored) {
            $this->getJson('/glosarium/cari?q=diabetes')->assertOk();
        }

        $this->postJson('/kritik-dan-saran', [])->assertUnprocessable();
    }

    public function test_feedback_quota_does_not_block_questionnaires_on_the_same_network(): void
    {
        foreach (range(1, 15) as $ignored) {
            $this->postJson('/kritik-dan-saran', [])->assertUnprocessable();
        }

        $this->postJson('/kritik-dan-saran', [])->assertTooManyRequests();
        $this->postJson('/kuesioner/igd', [])->assertUnprocessable();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function limitedRoutes(): array
    {
        return [
            'profil dokter' => ['dokter.profile'],
            'booking' => ['dokter.booking.dispatch'],
            'pratinjau' => ['content.preview'],
            'prospek' => ['crm-leads.store'],
            'unggah formulir' => ['dynamic-forms.upload'],
            'kirim formulir' => ['dynamic-forms.submit'],
            'kritik saran' => ['feedback.store'],
            'kuesioner igd' => ['questionnaire.igd.store'],
            'kuesioner rawat jalan' => ['questionnaire.rawat-jalan.store'],
            'kuesioner rawat inap' => ['questionnaire.rawat-inap.store'],
            'autocomplete' => ['glossary.search'],
        ];
    }

    #[DataProvider('limitedRoutes')]
    public function test_public_route_keeps_a_named_rate_limiter(string $routeName): void
    {
        $middleware = $this->app->make('router')->getRoutes()->getByName($routeName)?->gatherMiddleware() ?? [];
        $limiters = array_values(preg_grep('/^throttle:/', $middleware));

        $this->assertCount(1, $limiters);
        $this->assertDoesNotMatchRegularExpression('/^throttle:\d/', $limiters[0]);
    }

    public function test_api_reports_wrong_method_as_405_with_allowed_methods(): void
    {
        $this->getJson('/api/internal/webhook/cache-invalidate')
            ->assertStatus(405)
            ->assertHeader('Allow', 'POST')
            ->assertJson(['success' => false, 'status_code' => 405]);
    }

    public function test_api_reports_rate_limit_as_429_with_retry_after(): void
    {
        foreach (range(1, 60) as $ignored) {
            $this->postJson('/api/internal/webhook/cache-invalidate', []);
        }

        $response = $this->postJson('/api/internal/webhook/cache-invalidate', []);

        $response->assertTooManyRequests()->assertJson(['success' => false, 'status_code' => 429]);
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    public function test_api_hides_details_of_unexpected_errors(): void
    {
        config(['app.debug' => false]);
        $this->app->make('router')->get('/api/uji-error', fn () => throw new \RuntimeException('rahasia internal'));

        $this->getJson('/api/uji-error')
            ->assertInternalServerError()
            ->assertJson(['success' => false, 'status_code' => 500])
            ->assertDontSee('rahasia internal');
    }

    #[DataProvider('unsetTimeouts')]
    public function test_simrs_timeout_is_never_unlimited(?string $value): void
    {
        $previous = env('RS_API_TIMEOUT');

        try {
            $this->setTimeoutEnv($value);

            $this->assertGreaterThan(0, (require config_path('rsapi.php'))['timeout']);
        } finally {
            $this->setTimeoutEnv($previous === null ? null : (string) $previous);
        }
    }

    private function setTimeoutEnv(?string $value): void
    {
        unset($_SERVER['RS_API_TIMEOUT'], $_ENV['RS_API_TIMEOUT']);
        putenv($value === null ? 'RS_API_TIMEOUT' : "RS_API_TIMEOUT={$value}");
        if ($value !== null) {
            $_SERVER['RS_API_TIMEOUT'] = $_ENV['RS_API_TIMEOUT'] = $value;
        }
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function unsetTimeouts(): array
    {
        return ['tidak diisi' => [null], 'kosong' => [''], 'nol' => ['0']];
    }
}
