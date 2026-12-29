<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CmsPaginationTest extends TestCase
{
    private const CMS = 'http://cms.local.test/cms/api/v1';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();

        config([
            'cms_api.base_url' => self::CMS,
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
        ]);

        // Seperti CMS asli: per_page diabaikan dan tiap halaman berisi satu konten.
        Http::fake(fn (Request $request) => Http::response([
            'data' => [['title' => "Konten halaman {$request['page']}", 'slug' => "konten-{$request['page']}", 'category' => 'Panduan']],
            'meta' => ['last_page' => 3, 'per_page' => 1, 'total' => 3],
        ]));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function paginatedLists(): array
    {
        return ['berita' => ['/news'], 'artikel' => ['/articles']];
    }

    #[DataProvider('paginatedLists')]
    public function test_older_content_is_reachable_from_the_list(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee('Konten halaman 1')
            ->assertSee('href="'.url($path).'?page=2"', false);

        $this->get("{$path}?page=3&lang=en")
            ->assertOk()
            ->assertSee('Konten halaman 3')
            ->assertSee('aria-current="page" aria-label="Page 3"', false)
            ->assertSee('href="'.e(url($path).'?lang=en&page=2').'"', false);
    }

    #[DataProvider('paginatedLists')]
    public function test_page_beyond_the_last_one_is_not_found_and_never_reaches_the_cms(string $path): void
    {
        $this->get("{$path}?page=999")->assertNotFound();

        Http::assertNotSent(fn (Request $request): bool => (int) $request['page'] === 999);
    }

    public function test_library_search_covers_documents_from_every_page(): void
    {
        $this->get('/perpustakaan-online')
            ->assertOk()
            ->assertSee('Konten halaman 1')
            ->assertSee('Konten halaman 2')
            ->assertSee('Konten halaman 3');
    }
}
