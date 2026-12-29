<?php

namespace Tests\Feature;

use App\Exceptions\CmsApiException;
use App\Services\CmsApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DoctorProfileIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cms_api.base_url' => 'https://cms.invalid/cms/api/v1',
            'cms_api.cons_id' => 'TEST-READER',
            'cms_api.secret_key' => 'test-secret',
            'cache.default' => 'array',
        ]);
        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_profile_proxy_uses_paramedic_code_effective_language_and_projects_structured_fields(): void
    {
        Http::fake(['https://cms.invalid/cms/api/v1/doctors/DOC-1*' => Http::response(['data' => $this->profile()], 200)]);

        $this->getJson('/dokter/profil/DOC-1?lang=en')
            ->assertOk()
            ->assertJsonPath('data.paramedic_code', 'DOC-1')
            ->assertJsonPath('data.bio', 'Bio awal')
            ->assertJsonPath('data.specializations.0', 'Coronary Intervention')
            ->assertJsonPath('data.education.0.degree', 'Cardiology Specialist')
            ->assertJsonPath('data.education.0.institution', 'Diponegoro University')
            ->assertJsonPath('data.education.0.year', '2016')
            ->assertJsonPath('data.certifications.0.title', 'Interventional Fellowship')
            ->assertJsonPath('data.certifications.0.issuer', 'PERKI')
            ->assertJsonMissingPath('data.location')
            ->assertJsonMissingPath('data.experience');

        Http::assertSent(function ($request) {
            $timestamp = $request->header('X-Timestamp')[0];
            $signature = base64_encode(hash_hmac('sha256', $timestamp.'TEST-READER', 'test-secret', true));

            return str_contains($request->url(), 'lang=en') && $request->hasHeader('X-Signature', $signature);
        });
    }

    public function test_profile_proxy_normalizes_empty_structured_fields_to_empty_arrays(): void
    {
        Http::fake(['https://cms.invalid/cms/api/v1/doctors/DOC-EMPTY*' => Http::response([
            'data' => [
                'paramedic_code' => 'DOC-EMPTY',
                'name' => 'Dokter Kosong',
                'bio' => null,
                'specializations' => null,
                'education' => null,
                'certifications' => null,
                'is_active' => true,
                'is_profile_complete' => false,
            ],
        ], 200)]);

        $this->getJson('/dokter/profil/DOC-EMPTY?lang=id')
            ->assertOk()
            ->assertJsonPath('data.bio', null)
            ->assertJsonPath('data.specializations', [])
            ->assertJsonPath('data.education', [])
            ->assertJsonPath('data.certifications', []);
    }

    public function test_missing_profile_and_upstream_failure_are_different_states(): void
    {
        Http::fake(['https://cms.invalid/cms/api/v1/doctors/*' => Http::sequence()->push([], 404)->push([], 500)]);
        $this->getJson('/dokter/profil/DOC-1')->assertNotFound();
        $this->getJson('/dokter/profil/DOC-2')->assertStatus(503);
    }

    public function test_http_failures_are_not_cached_as_a_missing_profile(): void
    {
        Http::fake(['https://cms.invalid/cms/api/v1/doctors/*' => Http::sequence()->push([], 500)->push(['data' => $this->profile()], 200)]);
        $service = app(CmsApiService::class);
        try {
            $service->getDoctorByCode('DOC-1');
            $this->fail('Kegagalan CMS harus dibedakan dari 404.');
        } catch (CmsApiException) {
            $this->assertSame('DOC-1', $service->getDoctorByCode('DOC-1')['paramedic_code']);
        }
        Http::assertSentCount(2);
    }

    public function test_doctor_cache_without_tags_is_invalidated_without_losing_news_cache(): void
    {
        config(['cache.default' => 'file']);
        app()->setLocale('id');
        Http::fake([
            'https://cms.invalid/cms/api/v1/doctors/*' => Http::sequence()->push(['data' => $this->profile()], 200)
                ->push(['data' => [...$this->profile(), 'bio' => 'Bio baru']], 200),
            'https://cms.invalid/cms/api/v1/news*' => Http::response(['data' => [['title' => 'Berita']]], 200),
        ]);
        $service = app(CmsApiService::class);
        $service->invalidateCache('all');
        $this->assertSame('Bio awal', $service->getDoctorByCode('DOC-1')['bio']);
        $service->getNews();
        $this->assertSame('success', $service->invalidateCache('doctors')['status']);
        $this->assertSame('Bio baru', $service->getDoctorByCode('DOC-1')['bio']);
        $this->assertSame('Berita', $service->getNews()[0]['title']);
        Http::assertSentCount(3);
    }

    public function test_locale_cache_and_specialty_filters_do_not_mix(): void
    {
        Http::fake(['https://cms.invalid/cms/api/v1/doctors*' => Http::response(['data' => [$this->profile()]], 200)]);
        $service = app(CmsApiService::class);
        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);
            $service->getDoctors(['specialty' => 'SP-A']);
            $service->getDoctors(['specialty' => 'SP-B']);
            $service->getDoctors(['specialty' => 'SP-A']);
        }
        Http::assertSentCount(4);
    }

    public function test_doctors_list_and_profile_serve_last_good_during_cms_outage_and_clear_on_404(): void
    {
        Http::fake([
            'https://cms.invalid/cms/api/v1/doctors?*' => Http::sequence()
                ->push(['data' => [$this->profile()]], 200)
                ->push(['message' => 'Unavailable'], 503),
            'https://cms.invalid/cms/api/v1/doctors/DOC-1*' => Http::sequence()
                ->push(['data' => $this->profile()], 200)
                ->push(['message' => 'Server Error'], 500)
                ->push(['message' => 'Not Found'], 404)
                ->push(['message' => 'Server Error'], 500),
        ]);

        $service = app(CmsApiService::class);
        $list = $service->getDoctors();
        $detail = $service->getDoctorByCode('DOC-1');

        $this->assertCount(1, $list);
        $this->assertSame('DOC-1', $detail['paramedic_code']);

        $this->travel(601)->seconds();

        $this->assertSame($list, $service->getDoctors());
        $this->assertSame('DOC-1', $service->getDoctorByCode('DOC-1')['paramedic_code']);
        $this->assertNull($service->getDoctorByCode('DOC-1'));

        $this->expectException(CmsApiException::class);
        $service->getDoctorByCode('DOC-1');
    }

    public function test_rejected_credentials_are_logged_while_the_last_good_doctors_are_served(): void
    {
        Http::fake([
            'https://cms.invalid/cms/api/v1/doctors?*' => Http::sequence()
                ->push(['data' => [$this->profile()]], 200)
                ->push(['message' => 'Unauthorized'], 401),
            'https://cms.invalid/cms/api/v1/doctors/DOC-1*' => Http::sequence()
                ->push(['data' => $this->profile()], 200)
                ->push(['message' => 'Unauthorized'], 401),
        ]);
        $service = app(CmsApiService::class);
        $list = $service->getDoctors();
        $detail = $service->getDoctorByCode('DOC-1');
        $this->travel(601)->seconds();
        Log::spy();

        $listDuringOutage = $service->getDoctors();
        $detailDuringOutage = $service->getDoctorByCode('DOC-1');

        $this->assertSame($list, $listDuringOutage);
        $this->assertSame($detail, $detailDuringOutage);
        Log::shouldHaveReceived('warning')->twice();
    }

    public function test_doctors_list_404_is_logged_while_serving_last_good_and_single_profile_404_stays_silent(): void
    {
        Http::fake([
            'https://cms.invalid/cms/api/v1/doctors?*' => Http::sequence()
                ->push(['data' => [$this->profile()]], 200)
                ->push(['message' => 'Not Found'], 404),
            'https://cms.invalid/cms/api/v1/doctors/DOC-1*' => Http::sequence()
                ->push(['data' => $this->profile()], 200)
                ->push(['message' => 'Not Found'], 404)
                ->push(['message' => 'Server Error'], 500),
        ]);
        $service = app(CmsApiService::class);
        $list = $service->getDoctors();
        $this->assertSame('DOC-1', $service->getDoctorByCode('DOC-1')['paramedic_code']);

        $this->travel(601)->seconds();
        Log::spy();

        $this->assertSame($list, $service->getDoctors());
        $this->assertNull($service->getDoctorByCode('DOC-1'));

        Log::shouldHaveReceived('warning')
            ->with('CMS API - Data tidak diperoleh', ['path' => 'doctors', 'status' => 404])
            ->once();
        Log::shouldHaveReceived('warning')->once();

        $this->expectException(CmsApiException::class);
        $service->getDoctorByCode('DOC-1');
    }

    private function profile(): array
    {
        return [
            'paramedic_code' => 'DOC-1',
            'name' => 'Dokter Uji',
            'bio' => 'Bio awal',
            'specializations' => ['Coronary Intervention'],
            'education' => [
                [
                    'degree' => 'Cardiology Specialist',
                    'institution' => 'Diponegoro University',
                    'year' => '2016',
                ],
            ],
            'certifications' => [
                [
                    'title' => 'Interventional Fellowship',
                    'issuer' => 'PERKI',
                    'year' => '2021',
                ],
            ],
            'is_active' => true,
            'is_profile_complete' => true,
        ];
    }
}
