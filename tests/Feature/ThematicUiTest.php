<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Cms\SiteThemeDto;
use App\Services\DoctorApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThematicUiTest extends TestCase
{
    protected string $webhookConsId = 'CMS-WEBHOOK-TEST';

    protected string $webhookSecret = 'webhook-secret-key-test';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'cms_api.webhook.enabled' => true,
            'cms_api.webhook.cons_id' => $this->webhookConsId,
            'cms_api.webhook.secret_key' => $this->webhookSecret,
            'cms_api.webhook.tolerance_seconds' => 300,
            'thematic_ui.cms_enabled' => true,
            'thematic_ui.force_theme' => null,
            'thematic_ui.allow_query_preview' => true,
        ]);

        $this->mock(DoctorApiService::class, function ($mock): void {
            $mock->shouldReceive('getDaftarSpesialisasi')->andReturn([]);
        });
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function christmasCmsPayload(array $overrides = []): array
    {
        $now = Carbon::now('Asia/Jakarta');

        return array_replace_recursive([
            'id' => 1,
            'theme_key' => 'christmas',
            'campaign_version' => 'christmas-2026-v1',
            'is_active' => true,
            'starts_at' => $now->copy()->subDay()->toIso8601String(),
            'ends_at' => $now->copy()->addDays(10)->toIso8601String(),
            'features' => [
                'snow_enabled' => true,
                'ornaments_enabled' => true,
                'greeting_modal_enabled' => true,
            ],
            'greeting_modal' => [
                'badge' => [
                    'id' => 'Natal 2026 RS St. Elisabeth',
                    'en' => 'Christmas 2026 St. Elisabeth',
                ],
                'title' => [
                    'id' => 'Selamat Natal Penuh Damai',
                    'en' => 'A Peaceful Christmas Greeting',
                ],
                'message' => [
                    'id' => 'Kami tetap melayani Anda selama liburan Natal.',
                    'en' => 'We remain ready to serve you during Christmas.',
                ],
                'artwork_url' => null,
                'artwork_alt' => [
                    'id' => 'Ucapan Natal',
                    'en' => 'Christmas Card',
                ],
                'frequency_hours' => 24,
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, string>
     */
    private function webhookHeaders(array $body): array
    {
        $timestamp = (string) time();
        $signature = base64_encode(hash_hmac(
            'sha256',
            $timestamp.$this->webhookConsId.json_encode($body),
            $this->webhookSecret,
            true
        ));

        return [
            'X-Cons-ID' => $this->webhookConsId,
            'X-Timestamp' => $timestamp,
            'X-Signature' => $signature,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    public function test_active_christmas_theme_renders_full_home_experience_and_keeps_modal_home_only(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response([
                'success' => true,
                'data' => $this->christmasCmsPayload(),
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('data-theme="christmas"', false)
            ->assertSee('<meta name="site-theme" content="christmas">', false)
            ->assertSee('id="thematicGreetingModal"', false)
            ->assertSee('Selamat Natal Penuh Damai')
            ->assertSee('thematic-modal-close', false)
            ->assertDontSee('thematic-modal-actions', false)
            ->assertDontSee('thematic-modal-cta', false)
            ->assertDontSee('thematic-modal-dismiss', false)
            ->assertDontSee('Lanjutkan ke Beranda')
            ->assertSee('data-thematic-snow-canvas', false)
            ->assertSee('thematic-topbar-ribbon', false);

        $promotions = $this->get('/promotions');
        $promotions->assertOk()
            ->assertSee('data-theme="christmas"', false)
            ->assertSee('thematic-topbar-ribbon', false)
            ->assertDontSee('id="thematicGreetingModal"', false);
    }

    public function test_error_page_follows_the_active_christmas_theme(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response(['data' => $this->christmasCmsPayload()]),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['message' => 'Not Found'], 404),
        ]);

        $this->get('/news/berita-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('data-error-theme="christmas"', false);
    }

    public function test_theme_outside_schedule_window_or_inactive_falls_back_to_default(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $futurePayload = $this->christmasCmsPayload([
            'starts_at' => $now->copy()->addDays(2)->toIso8601String(),
            'ends_at' => $now->copy()->addDays(15)->toIso8601String(),
        ]);

        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response([
                'success' => true,
                'data' => $futurePayload,
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('data-theme="default"', false)
            ->assertDontSee('<meta name="site-theme"', false)
            ->assertDontSee('id="thematicGreetingModal"', false);

        $expiredDto = SiteThemeDto::fromCmsArray($this->christmasCmsPayload([
            'starts_at' => $now->copy()->subDays(15)->toIso8601String(),
            'ends_at' => $now->copy()->subHour()->toIso8601String(),
        ]));
        $this->assertFalse($expiredDto->isWithinSchedule($now));

        $inactiveDto = SiteThemeDto::fromCmsArray($this->christmasCmsPayload(['is_active' => false]));
        $this->assertFalse($inactiveDto->isWithinSchedule($now));
    }

    public function test_unknown_theme_key_and_cms_failure_fail_safely_to_default(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response([
                'success' => true,
                'data' => $this->christmasCmsPayload(['theme_key' => 'nonexistent_holiday']),
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-theme="default"', false);

        Cache::flush();
        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response(['message' => 'Error'], 500),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-theme="default"', false);
    }

    public function test_cms_payload_sanitizes_unsafe_urls_and_applies_bilingual_fallback_chain(): void
    {
        $dto = SiteThemeDto::fromCmsArray($this->christmasCmsPayload([
            'greeting_modal' => [
                'badge' => ['id' => 'Hanya Bahasa Indonesia', 'en' => ''],
                'title' => ['id' => '', 'en' => ''],
                'artwork_url' => 'javascript:alert(2)',
            ],
        ]));

        $enModal = $dto->localizedModal('en');

        $this->assertArrayNotHasKey('cta_url', $enModal);
        $this->assertArrayNotHasKey('cta_label', $enModal);
        $this->assertNull($enModal['artwork_url']);
        $this->assertSame('Hanya Bahasa Indonesia', $enModal['badge']);
        $this->assertSame('May the Peace of Christmas Be With You', $enModal['title']);
    }

    public function test_webhook_invalidates_site_themes_cache_immediately(): void
    {
        $call = 0;

        Http::fake(function ($request) use (&$call) {
            if (str_contains($request->url(), '/site-theme')) {
                $call++;

                return $call === 1
                    ? Http::response(['success' => true, 'data' => null], 200)
                    : Http::response(['success' => true, 'data' => $this->christmasCmsPayload()], 200);
            }

            return Http::response(['data' => []], 200);
        });

        $this->get('/')->assertOk()->assertSee('data-theme="default"', false);

        $body = [
            'module' => 'site_themes',
            'event' => 'theme.updated',
            'slug' => 'christmas',
            'timestamp' => time(),
        ];

        $this->postJson('/api/internal/webhook/cache-invalidate', $body, $this->webhookHeaders($body))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'module' => 'site_themes',
                ],
            ]);

        $this->get('/')->assertOk()->assertSee('data-theme="christmas"', false);
    }

    public function test_signed_preview_renders_site_theme_with_banner_noindex_and_no_store_headers(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/preview/site_themes/7*' => Http::response([
                'success' => true,
                'data' => $this->christmasCmsPayload([
                    'id' => 7,
                    'is_active' => false,
                ]),
                'meta' => [
                    'publication_state' => 'draft',
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->get('/preview?module=site_themes&id=7&token=signed-demo-token&lang=en');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('data-theme="christmas"', false)
            ->assertSee('data-preview-mode="true"', false)
            ->assertSee('A Peaceful Christmas Greeting')
            ->assertSee('Site Theme (EN)');

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_query_preview_override_works_in_non_production_and_is_blocked_in_production(): void
    {
        config(['thematic_ui.cms_enabled' => false]);

        $this->get('/?theme_preview=christmas')
            ->assertOk()
            ->assertSee('data-theme="christmas"', false)
            ->assertSee('id="thematicGreetingModal"', false);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->get('/?theme_preview=christmas')
                ->assertOk()
                ->assertSee('data-theme="default"', false)
                ->assertDontSee('id="thematicGreetingModal"', false);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_site_theme_cache_ttl_caps_to_next_transition_at_for_exact_schedule_cutover(): void
    {
        $startTime = Carbon::parse('2026-12-01 23:59:30', 'Asia/Jakarta');
        $transitionAt = Carbon::parse('2026-12-02 00:00:00', 'Asia/Jakarta');
        Carbon::setTestNow($startTime);

        $themeCalls = 0;

        try {
            config(['cms_api.cache_ttl.site_themes' => 300]);

            Http::fake(function ($request) use (&$themeCalls, $transitionAt) {
                if (str_contains($request->url(), '/site-theme')) {
                    $themeCalls++;

                    if ($themeCalls === 1) {
                        return Http::response([
                            'success' => true,
                            'data' => null,
                            'meta' => [
                                'timezone' => 'Asia/Jakarta',
                                'next_transition_at' => $transitionAt->toIso8601String(),
                            ],
                        ], 200);
                    }

                    return Http::response([
                        'success' => true,
                        'data' => $this->christmasCmsPayload([
                            'starts_at' => $transitionAt->toIso8601String(),
                            'ends_at' => $transitionAt->copy()->addDays(14)->toIso8601String(),
                        ]),
                        'meta' => [
                            'timezone' => 'Asia/Jakarta',
                            'next_transition_at' => $transitionAt->copy()->addDays(14)->toIso8601String(),
                        ],
                    ], 200);
                }

                return Http::response(['data' => []], 200);
            });

            // 30 detik sebelum jadwal: tema masih default dan cache dibatasi hingga ~32 detik.
            $this->get('/')->assertOk()->assertSee('data-theme="default"', false);
            $this->assertSame(1, $themeCalls);

            // 15 detik kemudian (masih sebelum jadwal): tetap pakai cache tanpa panggilan CMS baru.
            Carbon::setTestNow($startTime->copy()->addSeconds(15));
            $this->get('/')->assertOk()->assertSee('data-theme="default"', false);
            $this->assertSame(1, $themeCalls);

            // 35 detik kemudian (tepat melewati jadwal + grace 2 detik, jauh sebelum TTL 300 detik): otomatis aktif!
            Carbon::setTestNow($startTime->copy()->addSeconds(35));
            $this->get('/')->assertOk()->assertSee('data-theme="christmas"', false);
            $this->assertSame(2, $themeCalls);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_signed_preview_supports_multi_page_switcher_and_falls_back_safely_for_unknown_page(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/preview/site_themes/9*' => Http::response([
                'success' => true,
                'data' => $this->christmasCmsPayload([
                    'id' => 9,
                    'is_active' => false,
                ]),
                'meta' => [
                    'publication_state' => 'scheduled',
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $pages = [
            'dokter' => 'doctor-page-canvas',
            'glosarium' => 'defaultGlossaryContent',
            'ruang-perawatan' => 'ruang-perawatan-canvas',
            'fasilitas' => 'facilities-page-canvas',
            'informasi-pelanggan' => 'id="customer-info"',
        ];

        foreach ($pages as $pageKey => $expectedMarker) {
            $response = $this->get("/preview?module=site_themes&id=9&token=signed-demo-token&lang=id&page={$pageKey}");

            $response->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('data-theme="christmas"', false)
                ->assertSee('Tinjau Halaman:')
                ->assertSee('aria-current="page"', false)
                ->assertSee($expectedMarker, false);

            $this->assertStringContainsString('no-store', strtolower((string) $response->headers->get('Cache-Control')));
        }

        // Nilai page di luar allowlist harus fallback aman ke Beranda.
        $fallback = $this->get('/preview?module=site_themes&id=9&token=signed-demo-token&lang=id&page=invalid_page');
        $fallback->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('data-theme="christmas"', false)
            ->assertSee('class="home-canvas"', false);
    }

    public function test_theme_status_artisan_command_reports_diagnostics_and_refreshes_cache(): void
    {
        $call = 0;

        Http::fake(function ($request) use (&$call) {
            if (str_contains($request->url(), '/site-theme')) {
                $call++;

                return $call === 1
                    ? Http::response(['success' => true, 'data' => null], 200)
                    : Http::response(['success' => true, 'data' => $this->christmasCmsPayload()], 200);
            }

            return Http::response(['data' => []], 200);
        });

        $this->artisan('theme:status')
            ->assertSuccessful()
            ->expectsOutputToContain('default')
            ->expectsOutputToContain('cms_empty_or_unavailable');

        $this->artisan('theme:status', ['--refresh' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('christmas')
            ->expectsOutputToContain('cms_active');
    }

    public function test_greeting_modal_renders_without_action_or_dismiss_buttons_even_if_legacy_cta_payload_present(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/site-theme*' => Http::response([
                'success' => true,
                'data' => $this->christmasCmsPayload([
                    'greeting_modal' => [
                        'cta_label' => ['id' => 'Tombol Lama', 'en' => 'Legacy Button'],
                        'cta_url' => '/promotions',
                    ],
                ]),
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="thematicGreetingModal"', false)
            ->assertSee('class="thematic-modal-close"', false)
            ->assertDontSee('thematic-modal-actions', false)
            ->assertDontSee('thematic-modal-cta', false)
            ->assertDontSee('thematic-modal-dismiss', false)
            ->assertDontSee('Tombol Lama')
            ->assertDontSee('Lanjutkan ke Beranda');
    }

    public function test_promotions_and_facilities_expose_alternate_slugs_for_cross_locale_deep_links(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => [
                    [
                        'id' => 11,
                        'title' => 'Christmas MCU Package',
                        'slug' => 'christmas-mcu-package',
                        'alternate_slugs' => [
                            'id' => 'paket-mcu-natal',
                            'en' => 'christmas-mcu-package',
                        ],
                        'excerpt' => 'Special holiday checkup.',
                        'description' => '<p>Details</p>',
                        'image_path' => null,
                        'image_url' => null,
                        'start_date' => '2026-12-01',
                        'end_date' => '2026-12-31',
                        'is_active' => true,
                    ],
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response([
                'data' => [
                    [
                        'id' => 22,
                        'name' => '3 Tesla MRI',
                        'slug' => '3-tesla-mri',
                        'alternate_slugs' => [
                            'id' => 'mri-3-tesla',
                            'en' => '3-tesla-mri',
                        ],
                        'category' => 'Radiology',
                        'description' => '<p>High resolution imaging</p>',
                        'short_description' => 'MRI',
                        'image_path' => null,
                        'image_url' => null,
                        'highlights' => [],
                        'wa_link_text' => null,
                        'wa_number' => null,
                        'wa_prefilled_message' => null,
                        'wa_action_url' => null,
                        'has_appointment_cta' => false,
                    ],
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession(['locale' => 'en'])
            ->get('/promotions?promo=paket-mcu-natal')
            ->assertRedirect(route('promotions.show', ['slug' => 'christmas-mcu-package']));

        $this->withSession(['locale' => 'en'])
            ->get('/fasilitas?facility=mri-3-tesla')
            ->assertOk()
            ->assertSee('data-target="facility-3-tesla-mri"', false)
            ->assertSee('data-alt-slugs="3-tesla-mri|mri-3-tesla"', false);
    }

    public function test_all_six_curated_presets_render_dedicated_bundle_svg_ornaments_particles_and_bilingual_modal(): void
    {
        config(['thematic_ui.cms_enabled' => false]);

        $expectedPresets = [
            'christmas' => [
                'stylesheet' => 'resources/css/themes/theme-christmas.css',
                'particle_label_id' => 'Efek Salju',
                'svg_id' => 'rsesXmasBg',
                'title_id' => 'Damai Natal Menyertai Anda dan Keluarga',
            ],
            'new_year' => [
                'stylesheet' => 'resources/css/themes/theme-new-year.css',
                'particle_label_id' => 'Efek Kilau',
                'svg_id' => 'rsesNyBg',
                'title_id' => 'Menyambut Tahun Baru dengan Kesehatan dan Harapan',
            ],
            'lunar_new_year' => [
                'stylesheet' => 'resources/css/themes/theme-lunar-new-year.css',
                'particle_label_id' => 'Efek Lampion',
                'svg_id' => 'rsesLnyBg',
                'title_id' => 'Gong Xi Fa Cai, Sehat dan Sejahtera Bersama',
            ],
            'ramadan' => [
                'stylesheet' => 'resources/css/themes/theme-ramadan.css',
                'particle_label_id' => 'Efek Lentera',
                'svg_id' => 'rsesRamBg',
                'title_id' => 'Salam Hangat di Bulan Penuh Berkah',
            ],
            'easter' => [
                'stylesheet' => 'resources/css/themes/theme-easter.css',
                'particle_label_id' => 'Efek Fajar',
                'svg_id' => 'rsesEasBg',
                'title_id' => 'Damai dan Pengharapan Paskah bagi Anda',
            ],
            'independence' => [
                'stylesheet' => 'resources/css/themes/theme-independence.css',
                'particle_label_id' => 'Efek Perayaan',
                'svg_id' => 'rsesIndBg',
                'title_id' => 'Dirgahayu Kemerdekaan Republik Indonesia',
            ],
        ];

        $this->assertNull(SiteThemeDto::defaultTheme()->stylesheetEntry());

        foreach ($expectedPresets as $themeKey => $meta) {
            $dto = SiteThemeDto::fromPreset($themeKey, true);
            $this->assertSame($meta['stylesheet'], $dto->stylesheetEntry());

            $enModal = $dto->localizedModal('en');
            $this->assertNotSame('', $enModal['title']);
            $this->assertNotSame('', $enModal['message']);

            $response = $this->get("/?theme_preview={$themeKey}");
            $response->assertOk()
                ->assertSee("data-theme=\"{$themeKey}\"", false)
                ->assertSee("<meta name=\"site-theme\" content=\"{$themeKey}\">", false)
                ->assertSee("data-particle-style=\"{$themeKey}\"", false)
                ->assertSee($meta['particle_label_id'])
                ->assertSee($meta['svg_id'], false)
                ->assertSee($meta['title_id'])
                ->assertSee('aria-label="Tutup ucapan"', false);
        }
    }
}
