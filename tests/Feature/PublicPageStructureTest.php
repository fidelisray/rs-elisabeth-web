<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPageStructureTest extends TestCase
{
    private const FORM_TOKEN = 'FormUjiTokenLokal2026AB';

    private const DATA_USAGE_NOTE = 'Data yang Anda kirim melalui formulir di situs ini digunakan untuk menanggapi permintaan Anda';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1',
            'rsapi.enabled' => false,
        ]);

        Cache::flush();
        Http::fake(function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            if (str_contains($path, '/forms/')) {
                return Http::response(['data' => $this->dynamicForm()]);
            }

            $content = [
                'id' => 1,
                'title' => 'Konten Uji',
                'name' => 'Konten Uji',
                'slug' => 'konten-uji',
                'content' => '<p>Isi konten.</p>',
                'description' => '<p>Isi konten.</p>',
                'is_published' => true,
                'is_active' => true,
                'published_at' => '2026-12-20 08:00:00',
            ];

            return Http::response(['data' => str_ends_with($path, '/konten-uji') ? $content : [$content]]);
        });
    }

    /**
     * @return array<string, array{string, int, int}> alamat, status, jumlah catatan penggunaan data pribadi
     */
    public static function publicPages(): array
    {
        return [
            'beranda' => ['/', 200, 0],
            'dokter' => ['/dokter', 200, 0],
            'daftar promo' => ['/promotions', 200, 0],
            'detail promo' => ['/promotions/konten-uji', 200, 0],
            'fasilitas' => ['/fasilitas', 200, 0],
            'daftar ruang perawatan' => ['/ruang-perawatan', 200, 0],
            'detail ruang perawatan' => ['/ruang-perawatan/konten-uji', 200, 0],
            'tentang kami' => ['/tentang-kami', 200, 0],
            'informasi pelanggan' => ['/informasi-pelanggan', 200, 0],
            'daftar istilah kamus medis' => ['/glosarium', 200, 0],
            'detail istilah kamus medis' => ['/glosarium/anemia', 200, 0],
            'daftar artikel' => ['/articles', 200, 0],
            'detail artikel' => ['/articles/konten-uji', 200, 0],
            'daftar berita' => ['/news', 200, 0],
            'detail berita' => ['/news/konten-uji', 200, 0],
            'daftar perpustakaan online' => ['/perpustakaan-online', 200, 0],
            'detail perpustakaan online' => ['/perpustakaan-online/konten-uji', 200, 0],
            'formulir dari CMS' => ['/forms/'.self::FORM_TOKEN, 200, 0],
            'halaman tidak ditemukan' => ['/halaman-yang-tidak-ada', 404, 0],
            'kritik dan saran' => ['/kritik-dan-saran', 200, 1],
            'portal kuesioner' => ['/kuesioner', 200, 1],
            'kuesioner IGD' => ['/kuesioner/igd', 200, 1],
            'kuesioner rawat jalan' => ['/kuesioner/rawat-jalan', 200, 1],
            'kuesioner rawat inap' => ['/kuesioner/rawat-inap', 200, 1],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_each_page_has_exactly_one_main_heading(string $url, int $status): void
    {
        $html = (string) $this->get($url)->assertStatus($status)->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/i', $html));
    }

    #[DataProvider('publicPages')]
    public function test_personal_data_note_appears_only_on_feedback_and_questionnaire_pages(string $url, int $status, int $expectedNotes): void
    {
        $html = (string) $this->get($url)->assertStatus($status)->getContent();

        $this->assertSame($expectedNotes, substr_count($html, self::DATA_USAGE_NOTE));
    }

    /**
     * @return array<string, mixed>
     */
    private function dynamicForm(): array
    {
        return [
            'id' => 1,
            'public_token' => self::FORM_TOKEN,
            'slug' => 'formulir-uji',
            'status' => 'published',
            'title' => 'Formulir Uji',
            'mode' => 'questionnaire',
            'locale' => 'id',
            'published_version' => ['version_id' => 1, 'version_number' => 1, 'sections' => [[
                'section_key' => 'utama',
                'title' => 'Bagian 1',
                'sort_order' => 1,
                'fields' => [['field_key' => 'nama', 'type' => 'short_text', 'label' => 'Nama', 'is_required' => true, 'sort_order' => 1, 'options' => ['subtype' => 'text']]],
            ]]],
        ];
    }
}
