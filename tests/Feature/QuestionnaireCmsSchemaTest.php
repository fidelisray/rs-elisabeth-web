<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\QuestionnaireDefinition;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuestionnaireCmsSchemaTest extends TestCase
{
    private const CMS = 'http://cms.local.test/cms/api/v1';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();
        config([
            'cache.default' => 'array',
            'cms_api.base_url' => self::CMS,
            'thematic_ui.cms_enabled' => false,
        ]);
    }

    public function test_answers_to_questions_changed_in_the_cms_are_accepted_and_forwarded(): void
    {
        $this->fakeCms($this->schema());

        $this->postJson('/kuesioner/igd', $this->answers())->assertOk()->assertJson(['success' => true]);

        Http::assertSent(function (Request $request): bool {
            if (! str_ends_with($request->url(), '/questionnaires/igd')) {
                return false;
            }
            $payload = $request->data();

            return $payload['ratings'] === ['kebersihan_igd' => 'Bagus', 'speed_triage_arrival' => 'Puas']
                && $payload['demographics']['payment_method'] === 'Kartu Kredit';
        });
    }

    public function test_answers_outside_the_cms_schema_are_rejected(): void
    {
        $this->fakeCms($this->schema());

        $this->postJson('/kuesioner/igd', $this->answers(['kebersihan_igd' => 'Sangat Puas', 'payment_method' => 'Tunai']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kebersihan_igd', 'payment_method'])
            ->assertJsonMissingValidationErrors(['triage_efficiency', 'speed_triage_arrival']);
    }

    public function test_answer_options_keep_the_scale_order_that_the_mobile_layout_reverses(): void
    {
        $this->fakeCms($this->schema());

        $this->get('/kuesioner/igd')
            ->assertOk()
            ->assertSeeInOrder([
                'value="Buruk"', 'value="Bagus"',
                'value="Sangat Tidak Puas"', 'value="Tidak Puas"', 'value="Puas"', 'value="Sangat Puas"',
            ], false);
    }

    public function test_suggestion_requirement_follows_the_cms(): void
    {
        $this->fakeCms($this->schema(['is_suggestion_required' => true]));

        $this->postJson('/kuesioner/igd', $this->answers(['suggestions' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['suggestions']);
    }

    public function test_error_summary_links_to_the_question_text_from_the_cms(): void
    {
        $this->fakeCms($this->schema());

        $this->followingRedirects()
            ->from('/kuesioner/igd')
            ->post('/kuesioner/igd', $this->answers(['kebersihan_igd' => null]))
            ->assertOk()
            ->assertSee('href="#card_kebersihan_igd"', false)
            ->assertSee('Pertanyaan 1 (Bagaimana kebersihan ruang IGD?) - Mohon pilih salah satu penilaian pada pertanyaan ini.');
    }

    public function test_validation_errors_returned_by_the_cms_for_a_new_question_reach_the_patient(): void
    {
        $this->fakeCms($this->schema(), Http::response(['errors' => ['ratings.kebersihan_igd' => ['Jawaban ditolak CMS.']]], 422));

        $this->postJson('/kuesioner/igd', $this->answers())
            ->assertUnprocessable()
            ->assertJsonPath('errors.kebersihan_igd.0', 'Jawaban ditolak CMS.');
    }

    public function test_last_cms_schema_is_used_when_the_cms_fails_between_opening_and_submitting(): void
    {
        Http::fake([
            self::CMS.'/questionnaires/schema*' => Http::sequence()
                ->push(['data' => $this->schema()], 200)
                ->push(['message' => 'Server Error'], 500),
            self::CMS.'/questionnaires/igd' => Http::response(['success' => true], 201),
        ]);

        $this->get('/kuesioner/igd')->assertOk()->assertSee('Bagaimana kebersihan ruang IGD?');
        Carbon::setTestNow(Carbon::now()->addSeconds(3601));

        $this->postJson('/kuesioner/igd', $this->answers())->assertOk();
    }

    public function test_patient_waits_for_an_unavailable_schema_only_once_per_submission(): void
    {
        Http::fake([
            self::CMS.'/questionnaires/schema*' => Http::response([], 500),
            self::CMS.'/questionnaires/igd' => Http::response(['success' => true], 201),
        ]);
        $ratings = array_map(
            fn (string $scale): string => QuestionnaireDefinition::SCALES[$scale][3],
            QuestionnaireDefinition::QUESTIONS['igd'],
        );

        $this->postJson('/kuesioner/igd', $this->answers(['payment_method' => 'Tunai', ...$ratings]))->assertOk();

        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/questionnaires/schema')));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/questionnaires/igd')
            && $request->data()['ratings'] === $ratings);
    }

    public function test_questions_that_cannot_be_answered_safely_are_ignored(): void
    {
        $schema = $this->schema();
        $schema['units']['igd']['questions'][] = ['code' => 'hp_website', 'scale' => 'puas', 'text' => 'Menimpa honeypot'];
        $schema['units']['igd']['questions'][] = ['code' => 'answers.*', 'scale' => 'puas', 'text' => 'Kode wildcard'];
        $schema['units']['igd']['questions'][] = ['code' => 'tanpa_skala', 'scale' => 'tidak_ada', 'text' => 'Skala tidak dikenal'];
        $this->fakeCms($schema);

        $this->get('/kuesioner/igd')
            ->assertOk()
            ->assertSee('Bagaimana kebersihan ruang IGD?')
            ->assertDontSee('Menimpa honeypot')
            ->assertDontSee('Kode wildcard')
            ->assertDontSee('Skala tidak dikenal');
        $this->postJson('/kuesioner/igd', $this->answers())->assertOk();
        $this->postJson('/kuesioner/igd', $this->answers(['hp_website' => 'bot']))->assertUnprocessable();
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function fakeCms(array $schema, mixed $submission = null): void
    {
        Http::fake([
            self::CMS.'/questionnaires/schema*' => Http::response(['data' => $schema], 200),
            self::CMS.'/questionnaires/igd' => $submission ?? Http::response(['success' => true], 201),
        ]);
    }

    /**
     * @param  array<string, mixed>  $unit
     * @return array<string, mixed>
     */
    private function schema(array $unit = []): array
    {
        return [
            'scales' => ['mutu' => ['Buruk', 'Bagus']],
            'demographics' => ['payments' => ['Kartu Kredit', 'BPJS Kesehatan']],
            'units' => ['igd' => [
                'is_suggestion_required' => false,
                'questions' => [
                    ['code' => 'kebersihan_igd', 'scale' => 'mutu', 'text' => 'Bagaimana kebersihan ruang IGD?'],
                    ['code' => 'speed_triage_arrival', 'scale' => 'puas', 'text' => 'Seberapa cepat Anda ditangani?'],
                ],
                ...$unit,
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function answers(array $overrides = []): array
    {
        return [
            'age_group' => '15 - 64 tahun',
            'gender' => 'Perempuan',
            'payment_method' => 'Kartu Kredit',
            'kebersihan_igd' => 'Bagus',
            'speed_triage_arrival' => 'Puas',
            'suggestions' => 'Pertahankan.',
            ...$overrides,
        ];
    }
}
