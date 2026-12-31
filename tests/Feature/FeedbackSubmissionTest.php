<?php

namespace Tests\Feature;

use App\Services\CmsApiService;
use Mockery;
use Tests\TestCase;

class FeedbackSubmissionTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'reporter_name' => 'Fidelis Raymond',
            'relation_to_patient' => 'Diri Sendiri',
            'patient_name' => 'Fidelis Raymond',
            'phone_number' => '081234567890',
            'complaint_categories' => ['Tarif dan biaya pemeriksaan'],
            'complaint_detail' => 'Penjelasan keluhan pasien mengenai rincian biaya yang perlu diklarifikasi.',
            'expected_solution' => 'Penjelasan tertulis dari bagian administrasi.',
        ], $override);
    }

    public function test_feedback_page_can_be_rendered(): void
    {
        $response = $this->get(route('feedback.index'));

        $response->assertStatus(200);
        $response->assertSee('Formulir Keluhan & Masukan Pasien');
        $response->assertSee('Kirim Keluhan & Masukan');
    }

    public function test_feedback_submission_fails_when_required_fields_are_missing(): void
    {
        $response = $this->post(route('feedback.store'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['reporter_name', 'patient_name', 'phone_number']);
    }

    public function test_feedback_submission_blocks_honeypot_spam(): void
    {
        $response = $this->post(route('feedback.store'), $this->validPayload(['hp_website' => 'bot']));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['hp_website']);
    }

    public function test_feedback_submission_succeeds_when_cms_stores_it(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('submitFeedback')
            ->once()
            ->andReturn([
                'status' => 'success',
                'http_code' => 201,
                'ticket_number' => 'FB-20261024-ABC123',
                'message' => 'Feedback berhasil dikirimkan.',
            ]);

        $this->app->instance(CmsApiService::class, $mockCms);

        $response = $this->post(route('feedback.store'), $this->validPayload());

        $response->assertStatus(302);
        $response->assertRedirect(route('feedback.index'));
        $response->assertSessionHas('feedback_success', true);
        $response->assertSessionHas('ticket_number', 'FB-20261024-ABC123');
    }

    public function test_feedback_submission_fails_clearly_when_cms_does_not_store_it(): void
    {
        // CMS tidak menyimpan data (404). Pasien harus diberi tahu kegagalan, bukan tiket palsu.
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('submitFeedback')
            ->once()
            ->andReturn([
                'status' => 'error',
                'http_code' => 404,
                'message' => 'Not Found',
            ]);

        $this->app->instance(CmsApiService::class, $mockCms);

        $response = $this->post(route('feedback.store'), $this->validPayload());

        $response->assertStatus(302);
        $response->assertSessionHas('feedback_error');
        $response->assertSessionMissing('ticket_number');
        $response->assertSessionMissing('feedback_success');
    }

    public function test_feedback_ajax_submission_returns_503_json_when_cms_does_not_store_it(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('submitFeedback')
            ->once()
            ->andReturn([
                'status' => 'exception',
                'http_code' => 500,
                'message' => 'Connection refused',
            ]);

        $this->app->instance(CmsApiService::class, $mockCms);

        $response = $this->postJson(route('feedback.store'), $this->validPayload());

        $response->assertStatus(503);
        $response->assertJson(['success' => false]);
        $response->assertJsonMissing(['ticket_number' => 'FB-']);
    }

    public function test_feedback_ajax_submission_returns_json_with_ticket_when_stored(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('submitFeedback')
            ->once()
            ->andReturn([
                'status' => 'success',
                'http_code' => 201,
                'ticket_number' => 'FB-20261024-XYZ789',
            ]);

        $this->app->instance(CmsApiService::class, $mockCms);

        $response = $this->postJson(route('feedback.store'), $this->validPayload());

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'ticket_number' => 'FB-20261024-XYZ789',
        ]);
    }

    public function test_feedback_normalizes_indonesian_phone_and_rejects_sqli_and_invalid_inputs(): void
    {
        $mockCms = Mockery::mock(CmsApiService::class);
        $mockCms->shouldReceive('submitFeedback')
            ->once()
            ->withArgs(function (array $payload): bool {
                return ($payload['phone_number'] ?? null) === '081234567890'
                    && ($payload['reporter_name'] ?? null) === "dr. Maria Syafi'i";
            })
            ->andReturn([
                'status' => 'success',
                'http_code' => 201,
                'ticket_number' => 'FB-20261203-NORM01',
            ]);

        $this->app->instance(CmsApiService::class, $mockCms);

        $this->postJson(route('feedback.store'), $this->validPayload([
            'reporter_name' => "  dr.   Maria   Syafi'i ",
            'phone_number' => '+62 812-3456-7890',
        ]))->assertOk()
            ->assertJsonPath('ticket_number', 'FB-20261203-NORM01');

        // Percobaan SQLi pada nama, nomor telepon tercemar kutip, keluhan, dan kategori palsu harus ditolak 422.
        $this->postJson(route('feedback.store'), $this->validPayload([
            'reporter_name' => 'Budi -- DROP TABLE',
            'patient_name' => '=CMD|calc',
            'phone_number' => "081234567890' OR 1=1",
            'complaint_categories' => ['Kategori Injeksi Tidak Valid'],
            'complaint_detail' => "Waktu tunggu lama'; DELETE FROM feedbacks; --",
            'expected_solution' => "Solusi ' UNION SELECT null, version()",
        ]))->assertStatus(422)
            ->assertJsonValidationErrors([
                'reporter_name',
                'patient_name',
                'phone_number',
                'complaint_categories.0',
                'complaint_detail',
                'expected_solution',
            ]);
    }
}
