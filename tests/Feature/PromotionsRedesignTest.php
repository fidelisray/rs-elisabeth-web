<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PromotionsRedesignTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'services.whatsapp.number' => '6282138907740',
        ]);

        Cache::flush();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleCatalog(): array
    {
        $yesterday = Carbon::yesterday()->toDateString();
        $nextMonth = Carbon::now()->addMonth()->toDateString();

        return [
            [
                'id' => 1,
                'title' => 'Program Vaksinasi Influenza dan Pneumonia PCV20 Dewasa',
                'slug' => 'program-vaksinasi-influenza-pcv20',
                'alternate_slugs' => ['id' => 'program-vaksinasi-influenza-pcv20', 'en' => 'adult-influenza-pcv20-vaccination'],
                'excerpt' => 'Layanan imunisasi influenza dan pneumonia PCV20 dengan konsultasi dokter di Klinik Vaksinasi RS St. Elisabeth Semarang.',
                'description' => '<p>Detail vaksinasi dewasa lengkap dengan konsultasi dokter.</p>',
                'image_url' => 'http://rs-elisabeth-web.test/images/feature.jpg',
                'start_date' => $yesterday,
                'end_date' => $nextMonth,
                'is_active' => true,
                'is_featured' => true,
                'category' => ['id' => 1, 'slug' => 'vaksinasi', 'name' => 'Vaksinasi'],
                'price_items' => [
                    ['label' => 'Influenza 4-Strain', 'price' => 'Rp350.000'],
                    ['label' => 'Pneumonia PCV20', 'price' => 'Rp1.150.000'],
                    ['label' => 'Pneumonia + Influenza', 'price' => 'Rp1.400.000'],
                    ['label' => 'Item Keempat Detail Only', 'price' => 'Rp1.900.000'],
                ],
            ],
            [
                'id' => 2,
                'title' => 'Paket Pemeriksaan Laboratorium Profil Metabolik dan Diabetes',
                'slug' => 'paket-lab-metabolik-diabetes',
                'excerpt' => 'Pemantauan gula darah puasa, HbA1c, asam urat, dan kolesterol di Laboratorium Patologi Klinik 24 Jam.',
                'description' => '<p>Pemeriksaan laboratorium metabolik lengkap.</p>',
                'image_url' => 'http://rs-elisabeth-web.test/images/feature.jpg',
                'start_date' => $yesterday,
                'end_date' => $nextMonth,
                'is_active' => true,
                'is_featured' => false,
                'category' => ['id' => 2, 'slug' => 'laboratorium', 'name' => 'Laboratorium'],
                'price_items' => [],
            ],
            [
                'id' => 3,
                'title' => 'Paket Layanan Fisioterapi dan Rehabilitasi Medik Terpadu',
                'slug' => 'paket-fisioterapi-rehabilitasi',
                'excerpt' => 'Pilihan sesi fisioterapi Basic, Advance, dan Premium sesuai hasil evaluasi dokter spesialis rehabilitasi medik.',
                'description' => '<p>Layanan fisioterapi terpadu.</p>',
                'image_url' => 'http://rs-elisabeth-web.test/images/feature.jpg',
                'start_date' => $yesterday,
                'end_date' => $nextMonth,
                'is_active' => true,
                'is_featured' => false,
                'category' => ['id' => 3, 'slug' => 'rehabilitasi', 'name' => 'Rehabilitasi'],
                'price_items' => [],
            ],
            [
                'id' => 99,
                'title' => 'Promo Lama Sudah Berakhir',
                'slug' => 'promo-lama-berakhir',
                'excerpt' => 'Harus disembunyikan karena end_date sudah lewat.',
                'description' => '<p>Kadaluarsa.</p>',
                'start_date' => Carbon::now()->subMonths(2)->toDateString(),
                'end_date' => Carbon::yesterday()->toDateString(),
                'is_active' => true,
                'is_featured' => false,
                'category' => ['id' => 4, 'slug' => 'jantung', 'name' => 'Jantung'],
                'price_items' => [],
            ],
            [
                'id' => 100,
                'title' => 'Promo Nonaktif',
                'slug' => 'promo-nonaktif',
                'excerpt' => 'Harus disembunyikan karena is_active=false.',
                'description' => '<p>Nonaktif.</p>',
                'start_date' => $yesterday,
                'end_date' => $nextMonth,
                'is_active' => false,
                'is_featured' => false,
                'category' => ['id' => 4, 'slug' => 'jantung', 'name' => 'Jantung'],
                'price_items' => [],
            ],
        ];
    }

    public function test_promotions_index_renders_redesigned_catalog_filters_featured_and_hides_expired(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => $this->sampleCatalog(),
            ], 200),
        ]);

        $expectedWaMessage = rawurlencode('Halo RS St. Elisabeth, saya tertarik dengan Program Vaksinasi Influenza dan Pneumonia PCV20 Dewasa.');

        $this->get('/promotions')
            ->assertOk()
            ->assertSee('id="hero-section"', false)
            ->assertSee('class="promo-hero-section"', false)
            ->assertSee('id="promotions-list"', false)
            ->assertSee('class="promo-filter-card"', false)
            ->assertSee('class="promo-counter-pill"', false)
            ->assertSee('data-promo-total-count', false)
            ->assertDontSee('class="promo-container', false)
            ->assertSee('id="promoModal"', false)
            ->assertSee('id="promoModalDetailBtn"', false)
            ->assertDontSee('id="promoModalLeadBtn"', false)
            ->assertSee('data-promo-card', false)
            ->assertSee('class="promo-card-cta"', false)
            ->assertSee('class="btn-promo-detail"', false)
            ->assertSee('fa-circle-info', false)
            ->assertSee('class="btn-promo-wa-icon"', false)
            ->assertSee('aria-label="Pesan Paket Pemeriksaan Laboratorium Profil Metabolik dan Diabetes via WhatsApp"', false)
            ->assertDontSee('class="promo-card-desc"', false)
            ->assertDontSee('class="promo-card-category"', false)
            ->assertSee('id="promo-cta-banner"', false)
            ->assertSee('class="promo-cta-card"', false)
            ->assertSee('https://regonline.rs-elisabeth.com', false)
            ->assertSee('Daftar Online')
            ->assertSee('tel:0248502244', false)
            ->assertSee('(024) 8502244')
            ->assertSee('PROMO &amp; PAKET LAYANAN', false)
            ->assertSee('Paket kesehatan pilihan untuk Anda dan keluarga')
            ->assertSee('Semua (3)')
            ->assertSee('Vaksinasi')
            ->assertSee('Laboratorium')
            ->assertSee('Rehabilitasi')
            ->assertSee('PROMO UNGGULAN')
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('Influenza 4-Strain')
            ->assertSee('Rp350.000')
            ->assertSee('Rp1.400.000')
            ->assertDontSee('Item Keempat Detail Only')
            ->assertSee('Paket Layanan Lainnya')
            ->assertSee('2 paket tersedia')
            ->assertSee('loading="lazy"', false)
            ->assertSee('Bingung memilih paket yang tepat?')
            ->assertSee('Belum ada promo di kategori ini')
            ->assertSee('https://wa.me/6282138907740?text='.$expectedWaMessage, false)
            ->assertSee('/promotions/program-vaksinasi-influenza-pcv20', false)
            ->assertSee('/promotions/paket-lab-metabolik-diabetes', false)
            ->assertDontSee('Promo Lama Sudah Berakhir')
            ->assertDontSee('Promo Nonaktif');
    }

    public function test_promotions_index_falls_back_to_latest_when_no_featured_and_hides_empty_price_row(): void
    {
        $catalog = [
            [
                'id' => 10,
                'title' => 'Paket Skrining Jantung Terbaru',
                'slug' => 'paket-skrining-jantung-terbaru',
                'excerpt' => 'Evaluasi faktor risiko kardiovaskular.',
                'description' => '<p>Detail jantung.</p>',
                'is_active' => true,
                'is_featured' => false,
                'category' => ['id' => 5, 'slug' => 'jantung', 'name' => 'Jantung'],
                'price_items' => [],
            ],
        ];

        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response(['data' => $catalog], 200),
        ]);

        $this->get('/promotions')
            ->assertOk()
            ->assertSee('PROMO UNGGULAN')
            ->assertSee('Paket Skrining Jantung Terbaru')
            ->assertDontSee('class="promo-featured-prices"', false);
    }

    public function test_legacy_promo_query_parameter_redirects_to_promotion_detail_route(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => $this->sampleCatalog(),
            ], 200),
        ]);

        $this->get('/promotions?promo=adult-influenza-pcv20-vaccination')
            ->assertRedirect(route('promotions.show', ['slug' => 'program-vaksinasi-influenza-pcv20']));
    }

    public function test_promotion_detail_page_renders_full_price_items_and_rejects_expired_with_404(): void
    {
        $catalog = $this->sampleCatalog();

        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions/program-vaksinasi-influenza-pcv20*' => Http::response([
                'data' => $catalog[0],
            ], 200),
            'http://cms.local.test/api/v1/cms/promotions/promo-lama-berakhir*' => Http::response([
                'data' => $catalog[3],
            ], 200),
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => $catalog,
            ], 200),
        ]);

        $this->get('/promotions/program-vaksinasi-influenza-pcv20')
            ->assertOk()
            ->assertSee('id="hero-section"', false)
            ->assertSee('id="promotions-list"', false)
            ->assertDontSee('class="promo-container', false)
            ->assertSee('id="promoModal"', false)
            ->assertSee('class="promo-card-cta"', false)
            ->assertSee('class="btn-promo-detail"', false)
            ->assertSee('class="btn-promo-wa-icon"', false)
            ->assertDontSee('class="promo-card-desc"', false)
            ->assertDontSee('class="promo-card-category"', false)
            ->assertSee('Program Vaksinasi Influenza dan Pneumonia PCV20 Dewasa')
            ->assertSee('Item Keempat Detail Only')
            ->assertSee('Rp1.900.000')
            ->assertSee('Kembali ke Daftar Promo')
            ->assertSee('Paket Pemeriksaan Laboratorium Profil Metabolik dan Diabetes');

        $this->get('/promotions/promo-lama-berakhir')
            ->assertNotFound();
    }
}
