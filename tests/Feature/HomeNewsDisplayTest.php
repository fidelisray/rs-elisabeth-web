<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Services\CmsApiService;
use App\Services\DoctorApiService;
use Mockery;
use Tests\TestCase;

class HomeNewsDisplayTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_all_home_section_limits_are_exactly_three(): void
    {
        $this->assertSame(3, HomeController::HOME_NEWS_LIMIT);
        $this->assertSame(3, HomeController::HOME_ARTICLES_LIMIT);
        $this->assertSame(3, HomeController::HOME_PROMOTIONS_LIMIT);
    }

    public function test_home_page_displays_maximum_three_news_cards(): void
    {
        // Siapkan 7 dummy berita seperti response dari CMS
        $mockNews = [];
        for ($i = 1; $i <= 7; $i++) {
            $mockNews[] = [
                'id' => $i,
                'title' => "Berita Pengujian {$i}",
                'slug' => "berita-pengujian-{$i}",
                'category' => 'Kesehatan',
                'author' => 'Humas RS',
                'excerpt' => "Ringkasan berita ke-{$i} untuk pengujian.",
                'content' => "<p>Konten lengkap berita ke-{$i}</p>",
                'image_path' => "/images/news{$i}.jpg",
                'image_url' => "https://example.com/news{$i}.jpg",
                'is_published' => true,
                'created_at' => '2026-10-19 10:00:00',
            ];
        }

        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn([]);
        $mockCms->shouldReceive('getNews')->andReturn($mockNews);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHas('latestNews', function ($latestNews) {
            return count($latestNews) === 3;
        });

        // Pastikan berita 1, 2, 3 muncul
        $response->assertSee('Berita Pengujian 1');
        $response->assertSee('Berita Pengujian 2');
        $response->assertSee('Berita Pengujian 3');

        // Pastikan berita 4 tidak ikut dirender di home
        $response->assertDontSee('Berita Pengujian 4');

        // Pastikan class grid 3-kolom ada
        $response->assertSee('col-md-6 col-lg-4');
    }

    public function test_home_page_displays_maximum_three_articles(): void
    {
        $mockArticles = [];
        for ($i = 1; $i <= 6; $i++) {
            $mockArticles[] = [
                'id' => $i,
                'title' => "Artikel Kesehatan {$i}",
                'slug' => "artikel-kesehatan-{$i}",
                'excerpt' => "Ringkasan artikel {$i}.",
                'content' => "<p>Konten artikel {$i}.</p>",
                'image_path' => "/images/art{$i}.jpg",
                'image_url' => "https://example.com/art{$i}.jpg",
                'tags' => 'Penyakit Dalam',
                'author' => 'dr. Elisabeth',
                'views' => 10,
                'created_at' => '2026-10-19 10:00:00',
            ];
        }

        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn($mockArticles);
        $mockCms->shouldReceive('getNews')->andReturn([]);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHas('latestArticles', function ($articles) {
            return count($articles) === 3;
        });

        $response->assertSee('Artikel Kesehatan 1');
        $response->assertSee('Artikel Kesehatan 2');
        $response->assertSee('Artikel Kesehatan 3');
        $response->assertDontSee('Artikel Kesehatan 4');
    }

    public function test_home_page_displays_maximum_three_promotions(): void
    {
        $mockPromos = [];
        for ($i = 1; $i <= 6; $i++) {
            $mockPromos[] = [
                'id' => $i,
                'title' => "Paket Promo {$i}",
                'slug' => "paket-promo-{$i}",
                'excerpt' => "Ringkasan promo {$i}.",
                'description' => "Deskripsi promo {$i}.",
                'image_path' => "/images/promo{$i}.jpg",
                'image_url' => "https://example.com/promo{$i}.jpg",
                'is_active' => true,
            ];
        }
        array_unshift($mockPromos, ['id' => 99, 'title' => 'Promo Kedaluwarsa', 'slug' => 'promo-kedaluwarsa', 'is_active' => true, 'end_date' => '2020-01-01']);

        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn([]);
        $mockCms->shouldReceive('getNews')->andReturn([]);
        $mockCms->shouldReceive('getPromotions')->andReturn($mockPromos);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHas('promotions', function ($promos) {
            return count($promos) === 3;
        });

        $response->assertSee('Paket Promo 1');
        $response->assertSee('Paket Promo 2');
        $response->assertSee('Paket Promo 3');
        $response->assertDontSee('Paket Promo 4');
        $response->assertDontSee('Promo Kedaluwarsa');

        // Setiap kartu membawa data yang dibaca modal, plus tautan detail untuk pengguna keyboard
        $this->assertSame(3, preg_match_all('/<article\s[^>]*data-promo-card\s/', $response->getContent()));
        $response->assertSee('data-title="Paket Promo 1"', false);
        $response->assertSee('data-desc="Deskripsi promo 1."', false);
        $response->assertSee('href="'.route('promotions.show', ['slug' => 'paket-promo-1']).'"', false);
    }

    public function test_home_page_handles_empty_news_gracefully(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn([]);
        $mockCms->shouldReceive('getNews')->andReturn([]);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Berita Belum Tersedia');
        $response->assertSee('Artikel Belum Tersedia');
        $response->assertSee('Belum Ada Paket & Promo');
    }

    public function test_home_page_handles_missing_slug_safely(): void
    {
        $mockNews = [
            [
                'id' => 1,
                'title' => 'Berita Tanpa Slug',
                'slug' => null,
                'category' => null,
                'excerpt' => 'Ringkasan aman.',
                'image_url' => null,
                'is_published' => true,
                'created_at' => null,
            ],
        ];

        $mockArticles = [
            [
                'id' => 1,
                'title' => 'Artikel Tanpa Slug',
                'slug' => null,
                'tags' => null,
                'author' => null,
                'excerpt' => 'Ringkasan aman.',
                'content' => null,
                'image_url' => null,
                'views' => 0,
                'created_at' => null,
            ],
        ];

        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn($mockArticles);
        $mockCms->shouldReceive('getNews')->andReturn($mockNews);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Berita Tanpa Slug');
        $response->assertSee('Artikel Tanpa Slug');
        $response->assertSee(route('news.index'));
        $response->assertSee(route('articles.index'));
    }

    public function test_home_page_renders_faq_section_properly(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn([]);
        $mockCms->shouldReceive('getNews')->andReturn([]);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('frequently-ask-question');
        $response->assertSee('Pertanyaan yang Sering Diajukan');
        $response->assertSee('Kapan waktu jam kunjungan (besuk) pasien rawat inap?');
        $response->assertSee('Berapa jumlah maksimal pengunjung untuk setiap pasien?');
        $response->assertSee('Apakah anak-anak diizinkan berkunjung menjenguk pasien?');
        $response->assertSee('Bagaimana ketentuan bagi pengunjung yang sedang merasa kurang sehat?');
        $response->assertSee('Apa saja tata tertib yang perlu ditaati selama berkunjung?');
        $response->assertSee(route('customer-information.index'));
    }

    public function test_home_page_faq_renders_english_translations(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('warmHomeCache')->andReturn(0);
        $mockCms->shouldReceive('getArticles')->andReturn([]);
        $mockCms->shouldReceive('getNews')->andReturn([]);
        $mockCms->shouldReceive('getPromotions')->andReturn([]);
        $mockCms->shouldReceive('getBannerPromotions')->andReturn([]);
        $mockCms->shouldReceive('getFacilities')->andReturn([]);

        $mockDoctor = Mockery::mock(DoctorApiService::class);
        $mockDoctor->shouldReceive('getDaftarSpesialisasi')->andReturn([]);

        $this->app->instance(CmsApiService::class, $mockCms);
        $this->app->instance(DoctorApiService::class, $mockDoctor);

        $response = $this->withSession(['locale' => 'en'])->get('/');

        $response->assertStatus(200);
        $response->assertSee('Frequently Asked Questions');
        $response->assertSee('Information &amp; FAQ', false);
        $response->assertSee('What are the visiting hours for inpatient care?');
        $response->assertSee('Monday – Saturday');
        $response->assertSee('Sundays &amp; Public Holidays', false);
        $response->assertSee('What is the maximum number of visitors allowed per patient?');
        $response->assertSee('maximum 2 visitors');
        $response->assertSee('Are children allowed to visit inpatient rooms?');
        $response->assertSee('under 12 years of age');
        $response->assertSee('What are the guidelines for visitors who are feeling unwell?');
        $response->assertSee('refraining from visiting');
        $response->assertSee('What rules and etiquette must be observed during the visit?');
        $response->assertSee('Tranquility:');
        $response->assertSee('Hand Hygiene:');
        $response->assertSee('Punctuality:');
        $response->assertSee('Customer Information');
        $response->assertSee('Need More Assistance?');
        $response->assertSee('Chat on WhatsApp');
    }
}
