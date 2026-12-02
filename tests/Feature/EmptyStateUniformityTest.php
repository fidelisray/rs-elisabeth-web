<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmptyStateUniformityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'cms_api.base_url' => 'http://cms.test/api/v1/cms',
            'cms_api.cons_id' => 'web-client',
            'cms_api.secret_key' => 'secret-key',
        ]);
    }

    public function test_empty_cms_states_render_unified_empty_state_component_across_pages(): void
    {
        Http::fake([
            'http://cms.test/api/v1/cms/*' => Http::response([
                'data' => [],
            ], 200),
        ]);

        $pages = [
            '/ruang-perawatan' => [
                'title' => 'Data Ruangan Sedang Diperbarui',
                'expect_whatsapp' => true,
            ],
            '/fasilitas' => [
                'title' => 'Belum ada fasilitas yang ditambahkan.',
                'expect_whatsapp' => true,
            ],
            '/promotions' => [
                'title' => 'Belum Ada Paket &amp; Promo',
                'expect_whatsapp' => false,
            ],
            '/news' => [
                'title' => 'Berita Belum Tersedia',
                'expect_whatsapp' => false,
            ],
            '/articles' => [
                'title' => 'Artikel Belum Tersedia',
                'expect_whatsapp' => false,
            ],
            '/perpustakaan-online' => [
                'title' => 'Dokumen Perpustakaan Belum Tersedia',
                'expect_whatsapp' => false,
            ],
        ];

        foreach ($pages as $url => $expected) {
            $response = $this->get($url);

            $response->assertOk()
                ->assertSee('class="empty-state-card"', false)
                ->assertSee('class="empty-state-icon"', false)
                ->assertSee('class="empty-state-title"', false)
                ->assertSee('class="empty-state-desc', false)
                ->assertSee($expected['title'], false)
                ->assertDontSee('facility-empty-state', false)
                ->assertDontSee('facility-empty-cms', false)
                ->assertDontSee('empty-icon-wrapper', false)
                ->assertDontSee('btn-reset-room', false)
                ->assertDontSee('btn-reset-facility', false)
                ->assertDontSee('border: 2px dashed rgba(2, 97, 153, 0.2)', false);

            if ($expected['expect_whatsapp']) {
                $response->assertSee('empty-state-btn--whatsapp', false)
                    ->assertSee('Hubungi via WhatsApp');
            }
        }
    }

    public function test_populated_ruang_perawatan_and_fasilitas_render_hidden_unified_filter_empty_states(): void
    {
        Http::fake([
            'http://cms.test/api/v1/cms/room-facilities*' => Http::response([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Suite Anggrek',
                        'slug' => 'suite-anggrek',
                        'category' => 'premium',
                        'tagline' => 'Kenyamanan Ruang VIP',
                        'description' => '<p>Ruang perawatan nyaman.</p>',
                        'facilities' => ['AC', 'Wi-Fi'],
                    ],
                ],
            ], 200),
            'http://cms.test/api/v1/cms/facilities*' => Http::response([
                'data' => [
                    [
                        'id' => 10,
                        'name' => 'Instalasi Gawat Darurat',
                        'slug' => 'instalasi-gawat-darurat',
                        'category' => 'Layanan Darurat',
                        'short_description' => 'Layanan darurat 24 jam.',
                        'description' => '<p>Penanganan darurat terpadu.</p>',
                        'highlights' => [['name' => 'Siaga 24 Jam']],
                        'has_appointment_cta' => true,
                    ],
                ],
            ], 200),
        ]);

        $roomResponse = $this->get('/ruang-perawatan');
        $roomResponse->assertOk()
            ->assertSee('id="room-filter-empty"', false)
            ->assertSee('class="empty-state-card"', false)
            ->assertSee('id="btn-reset-room-search"', false)
            ->assertSee('empty-state-btn--outline', false)
            ->assertDontSee('empty-icon-wrapper', false)
            ->assertDontSee('class="btn-reset-room"', false);

        $facilityResponse = $this->get('/fasilitas');
        $facilityResponse->assertOk()
            ->assertSee('id="facility-filter-empty"', false)
            ->assertSee('class="empty-state-card"', false)
            ->assertSee('id="btn-reset-facility-filter"', false)
            ->assertSee('empty-state-btn--outline', false)
            ->assertDontSee('facility-empty-state', false)
            ->assertDontSee('class="btn-reset-facility"', false);
    }
}
