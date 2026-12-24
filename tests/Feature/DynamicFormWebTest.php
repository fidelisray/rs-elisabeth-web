<?php

namespace Tests\Feature;

use App\Http\Controllers\DynamicFormController;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DynamicFormWebTest extends TestCase
{
    private const TOKEN_UNLISTED = 'AbCdEf1234567890GhIjKlMn';

    private const TOKEN_PUBLIC = 'ZyXwVu9876543210TsRqPoNm';

    private const TOKEN_CLOSED = 'ClosedFormToken20261224A';

    private const TOKEN_MISSING = 'MissingFormToken20261224';

    private const TOKEN_ERROR = 'ServerErrFormToken202624';

    private const TOKEN_UPLOAD = 'UploadFormToken20261224X';

    private const TOKEN_LOCALE = 'LocaleFormToken20261224Y';

    private const TOKEN_RICHTEXT = 'RichTextFormToken2026124';

    private const TOKEN_LEGACY_FB = 'LegacyFeedbackToken20261';

    private const TOKEN_LEGACY_IGD = 'LegacyIgdSurveyToken2026';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cms_api.base_url' => 'https://cms.invalid/api/v1/cms',
            'cms_api.cons_id' => 'WEB-FRONTEND',
            'cms_api.secret_key' => 'test-secret',
            'cache.default' => 'array',
            'cms_api.legacy_form_slugs' => [
                'feedback' => null,
                'igd' => null,
                'rawat-jalan' => null,
                'rawat-inap' => null,
            ],
        ]);

        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_legacy_catalog_and_forms_index_return_404_while_static_questionnaires_remain_intact(): void
    {
        // Katalog /formulir dan /forms tanpa token tidak tersedia (private link only)
        $this->get('/formulir')->assertNotFound();
        $this->get('/formulir/survei-rajal-publik')->assertNotFound();
        $this->get('/forms')->assertNotFound();
        $this->get('/forms/short')->assertNotFound();

        // Rute 3 kuesioner kepuasan statis dan redirect typo /kuisioner tetap utuh
        $this->get('/kuisioner')->assertRedirect('/kuesioner');
        $this->get('/kuisioner/igd')->assertRedirect('/kuesioner/igd');
        $this->get(route('questionnaire.index'))->assertOk();
        $this->get(route('questionnaire.igd'))->assertOk();
        $this->get(route('questionnaire.rawat-jalan'))->assertOk();
        $this->get(route('questionnaire.rawat-inap'))->assertOk();
    }

    public function test_show_page_enforces_privacy_headers_thematic_attr_language_note_closed_schedule_and_404(): void
    {
        Http::fake([
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_UNLISTED => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_UNLISTED, 'qr-unlisted', [
                    'title' => 'Patient Satisfaction Survey',
                    'locale' => 'en',
                    'is_public_listed' => false,
                    'allow_multiple_submissions' => false,
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_PUBLIC => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_PUBLIC, 'public-listed', [
                    'title' => 'Kritik Layanan',
                    'mode' => 'feedback',
                    'locale' => 'id',
                    'is_public_listed' => false,
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_CLOSED => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_CLOSED, 'form-belum-buka', [
                    'starts_at' => now()->addDays(2)->toIso8601String(),
                    'is_accepting_responses' => false,
                    'closed_reason' => 'not_started',
                    'closed_message' => 'Formulir dibuka mulai lusa.',
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_MISSING => Http::response([
                'message' => 'Not Found',
            ], 404),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_ERROR => Http::response([], 500),
            'https://cms.invalid/api/v1/cms/theme/active*' => Http::response(['data' => null], 200),
        ]);

        // 1. Selalu noindex + X-Robots-Tag + private no-store + data-theme + zero link /formulir + cookie responden
        $res = $this->withSession(['locale' => 'id'])->get(route('dynamic-forms.show', ['token' => self::TOKEN_UNLISTED]));
        $res->assertOk();
        $res->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $res->assertSee('data-theme="default"', false);
        $res->assertSee('hospitalIconUrl', false);
        $res->assertDontSee('/formulir', false);
        $res->assertSee('Catatan bahasa:');
        $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $res->assertHeader('Pragma', 'no-cache');
        $cacheControl = (string) $res->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $res->assertCookie(DynamicFormController::RESPONDENT_COOKIE);

        // 2. Bisa dibuka pada locale EN tetap membawa noindex & catatan bahasa EN
        $enRes = $this->withSession(['locale' => 'en'])->get(route('dynamic-forms.show', ['token' => self::TOKEN_PUBLIC]));
        $enRes->assertOk();
        $enRes->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $enRes->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $enRes->assertSee('Language note:');

        // 3. Jadwal belum buka menampilkan status tutup dengan CTA Website RS (tanpa link katalog)
        $closedRes = $this->withSession(['locale' => 'id'])->get(route('dynamic-forms.show', ['token' => self::TOKEN_CLOSED]));
        $closedRes->assertOk();
        $closedRes->assertSee('Pengisian Formulir Ditutup');
        $closedRes->assertSee('Formulir dibuka mulai lusa.');
        $closedRes->assertSee('Website RS St. Elisabeth Semarang');
        $closedRes->assertDontSee('/formulir', false);

        // 4. Draft / token tidak valid -> 404
        $this->get(route('dynamic-forms.show', ['token' => self::TOKEN_MISSING]))->assertNotFound();

        // 5. Upstream 500 -> 503 error state dengan header privasi
        $errRes = $this->withSession(['locale' => 'id'])
            ->get(route('dynamic-forms.show', ['token' => self::TOKEN_ERROR]));
        $errRes->assertStatus(503)
            ->assertSee('Gagal Memuat Formulir')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_upload_and_submit_proxies_forward_signed_payload_respondent_cookie_and_422_errors(): void
    {
        $respondentUuid = (string) Str::uuid();

        Http::fake([
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_CLOSED => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_CLOSED, 'form-tutup', [
                    'is_accepting_responses' => false,
                    'closed_reason' => 'closed',
                    'closed_message' => 'Formulir ditutup sementara.',
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_UPLOAD => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_UPLOAD, 'survei-berkas', [
                    'mode' => 'feedback',
                    'allow_multiple_submissions' => false,
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_UPLOAD.'/uploads' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Berkas berhasil diunggah.',
                'data' => [
                    'upload_token' => 'tok-web-999',
                    'original_name' => 'bukti.pdf',
                    'size_bytes' => 128,
                    'mime_type' => 'application/pdf',
                ],
            ], 201),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_UPLOAD.'/submissions' => Http::sequence()
                ->push([
                    'success' => true,
                    'status_code' => 201,
                    'message' => 'Masukan dicatat.',
                    'data' => [
                        'submission_id' => 54,
                        'ticket_number' => 'DFB-20261119-WEB122',
                        'confirmation_message' => 'Masukan dicatat.',
                        'submitted_at' => '2026-11-19T08:59:00Z',
                    ],
                ], 201)
                ->push([
                    'success' => true,
                    'status_code' => 201,
                    'message' => 'Masukan dicatat.',
                    'data' => [
                        'submission_id' => 55,
                        'ticket_number' => 'DFB-20261119-WEB123',
                        'confirmation_message' => 'Masukan dicatat.',
                        'submitted_at' => '2026-11-19T09:00:00Z',
                    ],
                ], 201)
                ->push([
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'Kuota formulir penuh.',
                    'errors' => ['form' => ['Kuota pengisian formulir ini sudah penuh.']],
                ], 422),
        ]);

        // 1. Proxy upload via token
        $pdf = UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4 sample');
        $uploadRes = $this->postJson(route('dynamic-forms.upload', ['token' => self::TOKEN_UPLOAD]), [
            'field_key' => 'lampiran',
            'file' => $pdf,
        ]);
        $uploadRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.upload_token', 'tok-web-999');

        // 2. Honeypot ditolak di Web sebelum menyentuh CMS
        $this->postJson(route('dynamic-forms.submit', ['token' => self::TOKEN_UPLOAD]), [
            'hp_website' => 'spam-link',
            'answers' => ['komentar' => 'Halo'],
        ])->assertStatus(422)->assertJsonValidationErrors(['hp_website']);

        // 2b. Submit pertama kali tanpa cookie pada allow_multiple_submissions=false menerbitkan cookie otomatis
        $firstDirectRes = $this->postJson(route('dynamic-forms.submit', ['token' => self::TOKEN_UPLOAD]), [
            'version_id' => 10,
            'answers' => ['komentar' => 'Submit langsung tanpa GET'],
        ]);
        $firstDirectRes->assertStatus(201);
        $firstDirectRes->assertCookie(DynamicFormController::RESPONDENT_COOKIE);

        // 3. Proxy submit valid meneruskan respondent_key dari cookie
        $submitRes = $this->withCredentials()
            ->withCookie(DynamicFormController::RESPONDENT_COOKIE, $respondentUuid)
            ->postJson(route('dynamic-forms.submit', ['token' => self::TOKEN_UPLOAD]), [
                'version_id' => 10,
                'answers' => ['komentar' => 'Pelayanan baik', 'lampiran' => ['tok-web-999']],
                'source' => 'qr_barcode',
            ]);
        $submitRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ticket_number', 'DFB-20261119-WEB123');

        // 4. Penolakan kuota penuh 422 diteruskan dengan bersih
        $quotaRes = $this->withCredentials()
            ->withCookie(DynamicFormController::RESPONDENT_COOKIE, $respondentUuid)
            ->postJson(route('dynamic-forms.submit', ['token' => self::TOKEN_UPLOAD]), [
                'version_id' => 10,
                'answers' => ['komentar' => 'Submit kedua'],
            ]);
        $quotaRes->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.form.0', 'Kuota pengisian formulir ini sudah penuh.');

        // 5. Upload pada form tutup ditolak 422 tanpa memanggil endpoint /uploads CMS
        $this->postJson(route('dynamic-forms.upload', ['token' => self::TOKEN_CLOSED]), [
            'field_key' => 'lampiran',
            'file' => UploadedFile::fake()->createWithContent('bukti2.pdf', '%PDF-1.4'),
        ])->assertStatus(422)->assertJsonPath('message', 'Formulir ditutup sementara.');

        Http::assertSent(function ($request) use ($respondentUuid) {
            if (! str_ends_with($request->url(), '/'.self::TOKEN_UPLOAD.'/submissions')) {
                return false;
            }
            $body = json_decode($request->body(), true);

            return ($body['respondent_key'] ?? null) === $respondentUuid
                && ($body['source'] ?? null) === 'qr_barcode'
                && ($body['version_id'] ?? null) === 10;
        });
    }

    public function test_legacy_routes_coexist_and_delegate_only_when_token_mapping_is_configured(): void
    {
        // Default null: halaman statis /kritik-dan-saran & /kuesioner/igd tetap berjalan normal
        $this->get(route('feedback.index'))
            ->assertOk()
            ->assertSee('Formulir Keluhan & Masukan Pasien');
        $this->get(route('questionnaire.igd'))
            ->assertOk()
            ->assertSee('Kuesioner Kepuasan Pasien IGD');

        // Aktifkan delegasi opsional ke token formulir dinamis CMS
        config([
            'cms_api.legacy_form_slugs.feedback' => self::TOKEN_LEGACY_FB,
            'cms_api.legacy_form_slugs.igd' => self::TOKEN_LEGACY_IGD,
        ]);

        Http::fake([
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LEGACY_FB => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_LEGACY_FB, 'dinamis-kritik', [
                    'title' => 'Kritik Dinamis RS Elisabeth',
                    'mode' => 'feedback',
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LEGACY_IGD => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_LEGACY_IGD, 'dinamis-igd', [
                    'title' => 'Survei IGD Dinamis',
                    'mode' => 'questionnaire',
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LEGACY_FB.'/submissions' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Keluhan tercatat.',
                'data' => [
                    'submission_id' => 92,
                    'ticket_number' => 'DFB-20261119-LEG001',
                    'confirmation_message' => 'Keluhan tercatat.',
                    'submitted_at' => '2026-11-19T09:05:00Z',
                ],
            ], 201),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LEGACY_IGD.'/submissions' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Tersimpan.',
                'data' => [
                    'submission_id' => 91,
                    'ticket_number' => null,
                    'confirmation_message' => 'Tersimpan.',
                    'submitted_at' => '2026-11-19T09:00:00Z',
                ],
            ], 201),
            'https://cms.invalid/api/v1/cms/theme/active*' => Http::response(['data' => null], 200),
        ]);

        $this->get(route('feedback.index'))
            ->assertOk()
            ->assertSee('Kritik Dinamis RS Elisabeth');

        $this->postJson(route('feedback.store'), [
            'version_id' => 10,
            'answers' => ['komentar' => 'Masukan delegasi'],
        ])->assertStatus(201)->assertJsonPath('data.ticket_number', 'DFB-20261119-LEG001');

        $this->get(route('questionnaire.igd'))
            ->assertOk()
            ->assertSee('Survei IGD Dinamis')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->postJson(route('questionnaire.igd.store'), [
            'version_id' => 10,
            'answers' => ['komentar' => 'Cepat tanggap'],
        ])->assertStatus(201)->assertJsonPath('success', true);

        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/'.self::TOKEN_LEGACY_IGD.'/submissions')) {
                return false;
            }
            $body = json_decode($request->body(), true);

            return ($body['source'] ?? null) === 'qr_barcode';
        });
    }

    public function test_translates_system_submission_errors_to_active_web_locale(): void
    {
        Http::fake([
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LOCALE => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_LOCALE, 'survei-en', [
                    'locale' => 'id',
                    'allow_multiple_submissions' => false,
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_LOCALE.'/submissions' => Http::response([
                'success' => false,
                'status_code' => 422,
                'message' => 'Anda sudah pernah mengisi formulir ini sebelumnya.',
                'errors' => [
                    'respondent_key' => ['Anda sudah pernah mengisi formulir ini sebelumnya.'],
                ],
            ], 422),
        ]);

        $this->withSession(['locale' => 'en'])
            ->withCredentials()
            ->withCookie(DynamicFormController::RESPONDENT_COOKIE, (string) Str::uuid())
            ->postJson(route('dynamic-forms.submit', ['token' => self::TOKEN_LOCALE]), [
                'version_id' => 10,
                'answers' => ['komentar' => 'Good'],
                'locale' => 'en',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You have already submitted this form.')
            ->assertJsonPath('errors.respondent_key.0', 'You have already submitted this form.');
    }

    public function test_renders_sanitized_rich_text_form_description_in_intro_block(): void
    {
        $richDescription = '<p>Isi <strong>survei ini</strong> dengan jujur.</p><ul><li>Poin pertama</li><li>Poin kedua</li></ul>'
            .'<a href="https://rs-elisabeth.com/panduan">Panduan</a>'
            .'<script>alert("xss")</script><img src="x" onerror="alert(1)">';

        Http::fake([
            'https://cms.invalid/api/v1/cms/forms/'.self::TOKEN_RICHTEXT => Http::response([
                'data' => $this->formSchemaPayload(self::TOKEN_RICHTEXT, 'survei-rich-text', [
                    'title' => 'Survei Rich Text',
                    'description' => $richDescription,
                ]),
            ], 200),
            'https://cms.invalid/api/v1/cms/theme/active*' => Http::response(['data' => null], 200),
        ]);

        $show = $this->get(route('dynamic-forms.show', ['token' => self::TOKEN_RICHTEXT]))->assertOk();
        $show->assertSee('df-form-intro df-rich-text', false);
        $show->assertSee('<strong>survei ini</strong>', false);
        $show->assertSee('<li>Poin pertama</li>', false);
        $show->assertSee('rel="noopener noreferrer"', false);
        $show->assertDontSee('<script>', false);
        $show->assertDontSee('onerror', false);
        $show->assertDontSee('hero-subtitle', false);
    }

    private function formSchemaPayload(string $publicToken, string $slug, array $overrides = []): array
    {
        return array_merge([
            'id' => 10,
            'title' => 'Formulir Uji',
            'slug' => $slug,
            'public_token' => $publicToken,
            'description' => 'Deskripsi formulir uji.',
            'mode' => 'questionnaire',
            'locale' => 'id',
            'status' => 'published',
            'starts_at' => null,
            'ends_at' => null,
            'max_responses' => null,
            'allow_multiple_submissions' => true,
            'is_public_listed' => false,
            'is_accepting_responses' => true,
            'remaining_quota' => null,
            'closed_reason' => null,
            'closed_message' => null,
            'confirmation_message' => 'Terima kasih.',
            'published_version' => [
                'version_id' => 10,
                'version_number' => 1,
                'published_at' => '2026-11-19T08:00:00Z',
                'sections' => [[
                    'section_key' => 'sec_1',
                    'title' => 'Bagian 1',
                    'sort_order' => 1,
                    'next_section_rule' => ['action' => 'submit', 'target_section_key' => null],
                    'fields' => [[
                        'field_key' => 'komentar',
                        'type' => 'short_text',
                        'label' => 'Komentar',
                        'is_required' => true,
                        'sort_order' => 1,
                        'options' => ['subtype' => 'text'],
                    ]],
                ]],
            ],
        ], $overrides);
    }
}
