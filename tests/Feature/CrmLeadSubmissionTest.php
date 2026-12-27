<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class CrmLeadSubmissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'cms_api.cons_id' => 'WEB-TEST',
            'cms_api.secret_key' => 'SECRET-TEST-KEY',
            'cms_api.crm_leads.enabled' => true,
            'cms_api.crm_leads.sources' => ['promotion', 'facility_service', 'room_facility', 'general'],
        ]);

        Cache::flush();
    }

    public function test_crm_lead_submission_forwards_signed_payload_with_utm_and_returns_lead_code(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/leads' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Permintaan informasi berhasil diterima.',
                'data' => [
                    'lead_code' => 'LD-20261201-ABC123',
                    'status' => 'new',
                    'submitted_at' => '2026-12-01T10:30:00+07:00',
                ],
            ], 201),
        ]);

        $response = $this->postJson('/permintaan-informasi', [
            'full_name' => 'Budi Santoso',
            'phone_number' => '0812-3456-7890',
            'email' => 'budi@example.test',
            'message' => 'Mohon informasi rincian paket MCU jantung dan jadwal tersedia.',
            'source_type' => 'promotion',
            'privacy_consent' => true,
            'source_id' => 42,
            'utm_source' => 'instagram',
            'utm_campaign' => 'mcu_desember',
            'hp_website' => '',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.lead_code', 'LD-20261201-ABC123');

        Http::assertSent(function (Request $request): bool {
            $body = json_decode($request->body(), true);

            return $request->url() === 'http://cms.local.test/api/v1/cms/leads'
                && $request->hasHeader('X-Cons-ID')
                && $request->hasHeader('X-Timestamp')
                && $request->hasHeader('X-Signature')
                && ($body['phone_number'] ?? null) === '081234567890'
                && ($body['source_type'] ?? null) === 'promotion'
                && ($body['source_id'] ?? null) === 42
                && ($body['utm_source'] ?? null) === 'instagram'
                && ($body['utm_campaign'] ?? null) === 'mcu_desember'
                && ($body['source_channel'] ?? null) === 'web_public';
        });
    }

    public function test_crm_lead_submission_rejects_honeypot_and_invalid_inputs_without_calling_cms(): void
    {
        Http::fake();

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Bot Spam',
            'phone_number' => '081234567890',
            'message' => 'Spam message',
            'source_type' => 'general',
            'privacy_consent' => true,
            'hp_website' => 'https://spam.example',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['hp_website']);

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'A',
            'phone_number' => '123',
            'email' => 'not-an-email',
            'message' => 'Hi',
            'source_type' => 'invalid_source',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['full_name', 'phone_number', 'email', 'message', 'source_type']);

        Http::assertNothingSent();
    }

    public function test_personal_data_is_only_forwarded_after_the_visitor_consents(): void
    {
        Http::fake(['http://cms.local.test/api/v1/cms/leads' => Http::response([
            'success' => true,
            'data' => ['lead_code' => 'LD-20261227-CONS01', 'status' => 'new', 'submitted_at' => '2026-12-27T10:00:00+07:00'],
        ], 201)]);
        $lead = [
            'full_name' => 'Budi Santoso',
            'phone_number' => '(024) 8310076',
            'message' => 'Kamar "Lukas" #12 apakah masih tersedia?',
            'source_type' => 'general',
        ];

        foreach ([$lead, [...$lead, 'privacy_consent' => false]] as $withoutConsent) {
            $this->postJson('/permintaan-informasi', $withoutConsent)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['privacy_consent']);
        }
        Http::assertNothingSent();

        $this->postJson('/permintaan-informasi', [...$lead, 'privacy_consent' => true])->assertCreated();
        Http::assertSent(fn (Request $request): bool => $request['phone_number'] === '0248310076'
            && ! array_key_exists('privacy_consent', $request->data()));
    }

    public function test_crm_lead_submission_normalizes_indonesian_phone_and_email_and_blocks_sqli_payloads(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/leads' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Permintaan informasi berhasil diterima.',
                'data' => [
                    'lead_code' => 'LD-20261203-NORM01',
                    'status' => 'new',
                    'submitted_at' => '2026-12-03T13:30:00+07:00',
                ],
            ], 201),
        ]);

        // Format +628 dan email kapital dinormalisasi seragam sebelum dikirim ke CMS.
        $this->postJson('/permintaan-informasi', [
            'full_name' => '  dr.   Siti   Nur-Aini,   Sp.PD  ',
            'phone_number' => '+62 812-3456-7890',
            'email' => '  Siti.NurAini@RS-ELISABETH.CO.ID  ',
            'message' => "Saya ingin update jadwal kontrol dr. Syafi'i atau select paket rawat inap VIP.",
            'source_type' => 'general',
            'privacy_consent' => true,
            'utm_source' => 'instagram',
            'utm_campaign' => 'promo-desember',
        ])->assertCreated();

        Http::assertSent(function (Request $request): bool {
            $body = json_decode($request->body(), true);

            return ($body['full_name'] ?? null) === 'dr. Siti Nur-Aini, Sp.PD'
                && ($body['phone_number'] ?? null) === '081234567890'
                && ($body['email'] ?? null) === 'siti.nuraini@rs-elisabeth.co.id';
        });

        Http::fake();

        // Nomor telepon terselip kutip/huruf SQLi tidak boleh dibersihkan diam-diam lalu diloloskan.
        $this->postJson('/permintaan-informasi', [
            'full_name' => "Budi' OR '1'='1",
            'phone_number' => "081234567890' OR '1'='1",
            'email' => 'budi@localhost',
            'message' => "Mohon info'; DROP TABLE crm_leads; --",
            'source_type' => 'general',
            'privacy_consent' => true,
            'utm_source' => "' UNION SELECT * FROM users --",
            'utm_campaign' => 'promo -- drop',
        ])->assertStatus(422)
            ->assertJsonValidationErrors([
                'full_name',
                'phone_number',
                'email',
                'message',
                'utm_source',
                'utm_campaign',
            ]);

        // Payload non-skalar (array) pada field string harus ditolak 422 tanpa 500.
        $this->postJson('/permintaan-informasi', [
            'full_name' => ['Budi'],
            'phone_number' => ['081234567890'],
            'email' => ['budi@example.com'],
            'message' => ['Mohon informasi paket MCU'],
            'source_type' => 'general',
            'privacy_consent' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['full_name', 'phone_number', 'email', 'message']);

        Http::assertNothingSent();
    }

    public function test_crm_lead_submission_maps_upstream_429_and_503_with_zero_pii_in_logs(): void
    {
        Log::spy();

        Http::fake([
            'http://cms.local.test/api/v1/cms/leads' => Http::sequence()
                ->push(['success' => false, 'message' => 'Too many requests'], 429, ['Retry-After' => '45'])
                ->push(['success' => false, 'message' => 'Server error'], 500),
        ]);

        $payload = [
            'full_name' => 'PiiSecretPatientName',
            'phone_number' => '081299998888',
            'email' => 'pii.patient@example.test',
            'message' => 'PII_SECRET_COMPLAINT_TEXT mohon info layanan.',
            'source_type' => 'general',
            'privacy_consent' => true,
        ];

        $this->postJson('/permintaan-informasi', $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After', '45');

        $this->postJson('/permintaan-informasi', $payload)
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        $hasNoPii = function (string $message, array $context): bool {
            $serialized = $message.' '.json_encode($context, JSON_THROW_ON_ERROR);

            return ! str_contains($serialized, 'PiiSecretPatientName')
                && ! str_contains($serialized, '081299998888')
                && ! str_contains($serialized, 'pii.patient@example.test')
                && ! str_contains($serialized, 'PII_SECRET_COMPLAINT_TEXT');
        };
        // Penolakan kuota cukup warning; kiriman yang hilang karena gangguan CMS harus error.
        Log::shouldHaveReceived('warning')->once()->withArgs($hasNoPii);
        Log::shouldHaveReceived('error')->once()->withArgs($hasNoPii);
    }

    public function test_public_pages_hide_crm_lead_triggers_and_modal_while_preserving_whatsapp_ctas(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => [[
                    'id' => 11,
                    'title' => 'Paket MCU Jantung',
                    'slug' => 'paket-mcu-jantung',
                    'excerpt' => 'Ringkasan promo MCU.',
                    'description' => '<p>Detail MCU.</p>',
                    'is_active' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response([
                'data' => [[
                    'id' => 22,
                    'name' => 'IGD 24 Jam',
                    'slug' => 'igd-24-jam',
                    'category' => 'Layanan Darurat',
                    'description' => '<p>Siaga 24 jam.</p>',
                    'wa_action_url' => 'https://wa.me/6281234567890',
                    'has_appointment_cta' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/room-facilities/vip-anggrek*' => Http::response([
                'data' => [
                    'id' => 33,
                    'name' => 'VIP Anggrek',
                    'slug' => 'vip-anggrek',
                    'tagline' => 'Kamar VIP',
                    'description' => '<p>Deskripsi VIP.</p>',
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/lead-topics*' => Http::response([
                'data' => [
                    ['id' => 1, 'slug' => 'jadwal-dokter', 'name' => 'Pendaftaran & Jadwal Dokter', 'sort_order' => 1],
                    ['id' => 2, 'slug' => 'bpjs-asuransi', 'name' => 'BPJS & Asuransi Rekanan', 'sort_order' => 2],
                ],
            ], 200),
        ]);

        $this->get('/promotions')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertSee('data-promo-featured', false)
            ->assertSee('/promotions/paket-mcu-jantung', false)
            ->assertDontSee('data-bs-target="#promoModal"', false)
            ->assertDontSee('data-crm-lead-trigger', false)
            ->assertDontSee('id="promoModalLeadBtn"', false)
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false)
            ->assertDontSee('TEMP HIDDEN: CRM Leads', false);

        $this->get('/fasilitas')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertDontSee('data-crm-lead-trigger', false)
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false)
            ->assertDontSee('TEMP HIDDEN: CRM Leads', false);

        $this->get('/ruang-perawatan/vip-anggrek')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertSee('regonline.rs-elisabeth.com', false)
            ->assertDontSee('data-crm-lead-trigger', false)
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false)
            ->assertDontSee('TEMP HIDDEN: CRM Leads', false);

        $this->get('/informasi-pelanggan')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertDontSee('data-crm-lead-trigger', false)
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false)
            ->assertDontSee('TEMP HIDDEN: CRM Leads', false);
    }

    public function test_global_feature_flag_disables_all_triggers_modals_and_submission_endpoint(): void
    {
        config(['cms_api.crm_leads.enabled' => false]);

        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => [[
                    'id' => 11,
                    'title' => 'Paket MCU Jantung',
                    'slug' => 'paket-mcu-jantung',
                    'excerpt' => 'Ringkasan promo MCU.',
                    'description' => '<p>Detail MCU.</p>',
                    'is_active' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response([
                'data' => [[
                    'id' => 22,
                    'name' => 'IGD 24 Jam',
                    'slug' => 'igd-24-jam',
                    'category' => 'Layanan Darurat',
                    'description' => '<p>Siaga 24 jam.</p>',
                    'wa_action_url' => 'https://wa.me/6281234567890',
                    'has_appointment_cta' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/room-facilities/vip-anggrek*' => Http::response([
                'data' => [
                    'id' => 33,
                    'name' => 'VIP Anggrek',
                    'slug' => 'vip-anggrek',
                    'tagline' => 'Kamar VIP',
                    'description' => '<p>Deskripsi VIP.</p>',
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/lead-topics*' => Http::response([
                'data' => [
                    ['id' => 1, 'slug' => 'jadwal-dokter', 'name' => 'Pendaftaran & Jadwal Dokter', 'sort_order' => 1],
                    ['id' => 2, 'slug' => 'bpjs-asuransi', 'name' => 'BPJS & Asuransi Rekanan', 'sort_order' => 2],
                ],
            ], 200),
        ]);

        foreach (['/promotions', '/fasilitas', '/ruang-perawatan/vip-anggrek', '/informasi-pelanggan'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('wa.me')
                ->assertDontSee('data-crm-lead-trigger', false)
                ->assertDontSee('id="crmLeadModal"', false);
        }

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Budi Santoso',
            'phone_number' => '081234567890',
            'message' => 'Mohon info paket MCU.',
            'source_type' => 'promotion',
            'privacy_consent' => true,
            'source_id' => 11,
        ])->assertStatus(503)
            ->assertJsonPath('success', false);

        Http::assertNotSent(static fn (Request $request): bool => $request->url() === 'http://cms.local.test/api/v1/cms/leads');
    }

    public function test_per_source_feature_flag_enables_selected_pilot_pages_and_blocks_disabled_sources(): void
    {
        config([
            'cms_api.crm_leads.enabled' => true,
            'cms_api.crm_leads.sources' => ['promotion', 'room_facility'],
        ]);

        Http::fake([
            'http://cms.local.test/api/v1/cms/promotions*' => Http::response([
                'data' => [[
                    'id' => 11,
                    'title' => 'Paket MCU Jantung',
                    'slug' => 'paket-mcu-jantung',
                    'excerpt' => 'Ringkasan promo MCU.',
                    'description' => '<p>Detail MCU.</p>',
                    'is_active' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/facilities*' => Http::response([
                'data' => [[
                    'id' => 22,
                    'name' => 'IGD 24 Jam',
                    'slug' => 'igd-24-jam',
                    'category' => 'Layanan Darurat',
                    'description' => '<p>Siaga 24 jam.</p>',
                    'wa_action_url' => 'https://wa.me/6281234567890',
                    'has_appointment_cta' => true,
                ]],
            ], 200),
            'http://cms.local.test/api/v1/cms/room-facilities/vip-anggrek*' => Http::response([
                'data' => [
                    'id' => 33,
                    'name' => 'VIP Anggrek',
                    'slug' => 'vip-anggrek',
                    'tagline' => 'Kamar VIP',
                    'description' => '<p>Deskripsi VIP.</p>',
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/leads' => Http::response([
                'success' => true,
                'status_code' => 201,
                'message' => 'Permintaan informasi berhasil diterima.',
                'data' => [
                    'lead_code' => 'LD-20261205-PILOT1',
                    'status' => 'new',
                    'submitted_at' => '2026-12-05T09:00:00+07:00',
                ],
            ], 201),
        ]);

        foreach (['/promotions', '/ruang-perawatan/vip-anggrek', '/fasilitas', '/informasi-pelanggan'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('wa.me')
                ->assertDontSee('data-crm-lead-trigger', false)
                ->assertDontSee('id="crmLeadModal"', false)
                ->assertDontSee('crm-lead-modal.js', false);
        }

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Siti Aminah',
            'phone_number' => '081234567890',
            'message' => 'Mohon info fasilitas IGD.',
            'source_type' => 'facility_service',
            'privacy_consent' => true,
            'source_id' => 22,
        ])->assertStatus(503)
            ->assertJsonPath('success', false);

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Siti Aminah',
            'phone_number' => '081234567890',
            'message' => 'Mohon info umum jam besuk.',
            'source_type' => 'general',
            'privacy_consent' => true,
        ])->assertStatus(503)
            ->assertJsonPath('success', false);

        Http::assertNotSent(static fn (Request $request): bool => $request->url() === 'http://cms.local.test/api/v1/cms/leads');

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Siti Aminah',
            'phone_number' => '081234567890',
            'message' => 'Mohon info promo MCU jantung.',
            'source_type' => 'promotion',
            'privacy_consent' => true,
            'source_id' => 11,
        ])->assertCreated()
            ->assertJsonPath('data.lead_code', 'LD-20261205-PILOT1');
    }

    public function test_customer_information_page_hides_lead_modal_while_endpoint_forwards_lead_topic_id(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/lead-topics*' => Http::response([
                'data' => [
                    ['id' => 5, 'slug' => 'pendaftaran-jadwal-dokter', 'name' => 'Pendaftaran & Jadwal Dokter', 'sort_order' => 1],
                    ['id' => 6, 'slug' => 'bpjs-asuransi', 'name' => 'BPJS & Asuransi Rekanan', 'sort_order' => 2],
                ],
            ], 200),
            'http://cms.local.test/api/v1/cms/leads' => Http::response([
                'success' => true,
                'status_code' => 201,
                'data' => [
                    'lead_code' => 'LD-20261205-TOP001',
                    'submitted_at' => '2026-12-05T10:30:00+07:00',
                ],
            ], 201),
        ]);

        $this->get('/informasi-pelanggan')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertDontSee('id="crmLeadTopicId"', false)
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false);

        $this->postJson('/permintaan-informasi', [
            'full_name' => 'Andi Wijaya',
            'phone_number' => '081234567890',
            'message' => 'Mohon info jadwal dokter jantung besok.',
            'source_type' => 'general',
            'privacy_consent' => true,
            'lead_topic_id' => 5,
        ])->assertCreated()
            ->assertJsonPath('data.lead_code', 'LD-20261205-TOP001');

        Http::assertSent(static function (Request $request): bool {
            if ($request->url() !== 'http://cms.local.test/api/v1/cms/leads') {
                return false;
            }
            $data = $request->data();

            return ($data['source_type'] ?? null) === 'general'
                && ($data['lead_topic_id'] ?? null) === 5
                && ($data['source_id'] ?? null) === null;
        });
    }

    public function test_customer_information_page_fails_safe_when_cms_lead_topics_endpoint_errors(): void
    {
        Http::fake([
            'http://cms.local.test/api/v1/cms/lead-topics*' => Http::response(['message' => 'Server Error'], 500),
        ]);

        $this->get('/informasi-pelanggan')
            ->assertOk()
            ->assertSee('wa.me')
            ->assertDontSee('id="crmLeadModal"', false)
            ->assertDontSee('crm-lead-modal.js', false);
    }
}
