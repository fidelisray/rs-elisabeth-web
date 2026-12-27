<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'services.regonline.base_url' => 'https://regonline.example.test/daftar',
            'security.csp.mode' => 'report-only',
            'security.csp.report_uri' => null,
            'security.hsts_max_age' => 86400,
        ]);

        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['http://cms.local.test/*' => Http::response(['data' => [
            ['id' => 1, 'title' => 'Panduan', 'slug' => 'panduan', 'name' => 'Panduan', 'description' => 'Isi'],
        ]], 200)]);

        // Tes tidak boleh terpengaruh server Vite yang sedang berjalan di komputer pengembang.
        Vite::useHotFile(storage_path('framework/testing/tidak-ada.hot'));
    }

    public function test_pages_report_policy_violations_without_blocking_by_default(): void
    {
        $response = $this->get('/tentang-kami')->assertOk()->assertHeaderMissing('Content-Security-Policy');
        $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');

        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("form-action 'self' https://regonline.example.test;", $policy);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-(?:inline|eval)'/", $policy);
    }

    public function test_policy_can_be_enforced_or_switched_off_without_a_code_change(): void
    {
        config(['security.csp.mode' => 'enforce', 'security.csp.report_uri' => 'https://laporan.example.test/csp']);
        $enforced = $this->get('/tentang-kami')->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $this->assertStringEndsWith('report-uri https://laporan.example.test/csp', (string) $enforced->headers->get('Content-Security-Policy'));

        config(['security.csp.mode' => 'off']);
        $this->get('/tentang-kami')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function pagesWithInlineScripts(): array
    {
        return [
            'perpustakaan online' => ['/perpustakaan-online', 200],
            'kuesioner' => ['/kuesioner/igd', 200],
            'halaman error' => ['/halaman-yang-tidak-ada', 404],
        ];
    }

    #[DataProvider('pagesWithInlineScripts')]
    public function test_every_executable_script_carries_the_nonce_of_its_own_response(string $url, int $status): void
    {
        $response = $this->get($url)->assertStatus($status);
        $nonce = $this->nonce($response);

        preg_match_all('/<script\b(?![^>]*type="application\/(?:ld\+)?json")[^>]*>/', (string) $response->getContent(), $scripts);

        $this->assertNotEmpty($scripts[0]);
        foreach ($scripts[0] as $script) {
            $this->assertStringContainsString('nonce="'.$nonce.'"', $script);
        }
        $this->assertNotSame($nonce, $this->nonce($this->get($url)));
    }

    public function test_templates_contain_no_inline_event_handlers_the_policy_would_block(): void
    {
        $offenders = [];
        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(resource_path('js'))] as $file) {
            if (preg_match('/<[^>]*\son(?:click|error|load|submit|change|input)=/i', $file->getContents()) === 1) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_non_html_responses_have_no_content_security_policy(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_https_visitors_are_told_to_stay_on_https(): void
    {
        $this->get('https://rs.example.test/robots.txt')->assertHeader('Strict-Transport-Security', 'max-age=86400');
        $this->get('http://rs.example.test/robots.txt')->assertHeaderMissing('Strict-Transport-Security');

        config(['security.hsts_max_age' => 0]);
        $this->get('https://rs.example.test/robots.txt')->assertHeaderMissing('Strict-Transport-Security');
    }

    private function nonce(TestResponse $response): string
    {
        $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]{20,})'/", $policy, $matches));

        return $matches[1];
    }
}
