<?php

namespace App\Services;

use App\Support\PatientFormErrors;
use App\Support\QuestionnaireDefinition;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim kuesioner kepuasan pasien ke CMS API.
 *
 * Tidak ada fallback mock: kegagalan CMS dilaporkan ke pengguna, bukan dianggap berhasil.
 */
class QuestionnaireService
{
    protected CmsApiService $cmsApi;

    public function __construct(?CmsApiService $cmsApi = null)
    {
        $this->cmsApi = $cmsApi ?? app(CmsApiService::class);
    }

    /**
     * Selesaikan skema pertanyaan, skala, dan demografi per unit dari CMS API
     * dengan fallback aman ke QuestionnaireDefinition lokal jika CMS sedang offline.
     *
     * @return array{
     *     questions: list<array{name: string, text: string, scale: string}>,
     *     scales: array<string, list<string>>,
     *     demographics: array{age_groups: list<string>, genders: list<string>, payments: list<string>},
     *     suggestion_prompt: string,
     *     is_suggestion_required: bool,
     *     source_mode: string
     * }
     */
    public function resolveUnitSchema(string $type): array
    {
        $remote = $this->cmsApi->getQuestionnaireSchema();
        $remoteUnit = is_array($remote['units'][$type] ?? null) ? $remote['units'][$type] : null;
        $remoteDemo = is_array($remote['demographics'] ?? null) ? $remote['demographics'] : [];

        if ($remoteUnit !== null && ! empty($remoteUnit['questions']) && is_array($remoteUnit['questions'])) {
            $scales = $this->mergeScales($remote['scales'] ?? null);
            $questions = [];
            foreach ($remoteUnit['questions'] as $item) {
                $code = is_string($item['code'] ?? null) ? $item['code'] : '';
                $text = is_string($item['text'] ?? null) ? $item['text'] : '';
                $scale = is_string($item['scale'] ?? null) ? $item['scale'] : 'puas';
                if ($text === '' || ! isset($scales[$scale]) || ! QuestionnaireDefinition::isValidQuestionCode($code)) {
                    Log::warning('Butir kuesioner dari CMS diabaikan karena tidak lengkap', ['type' => $type, 'code' => $code, 'scale' => $scale]);

                    continue;
                }

                $questions[] = [
                    'name' => $code,
                    'text' => $text,
                    'scale' => $scale,
                ];
            }

            $demographics = [];
            foreach (QuestionnaireDefinition::DEMOGRAPHIC_OPTIONS as $group => $defaults) {
                $demographics[$group] = $this->stringList($remoteDemo[$group] ?? null) ?: $defaults;
            }

            if ($questions !== []) {
                return [
                    'questions' => $questions,
                    'scales' => $scales,
                    'demographics' => $demographics,

                    'suggestion_prompt' => is_string($remoteUnit['suggestion_prompt'] ?? null) && $remoteUnit['suggestion_prompt'] !== ''
                        ? $remoteUnit['suggestion_prompt']
                        : $this->defaultSuggestionPrompt($type),
                    'is_suggestion_required' => (bool) ($remoteUnit['is_suggestion_required'] ?? ($type === 'rawat-jalan')),
                    'source_mode' => 'cms_api',
                ];
            }
        }

        $fallbackQuestions = [];
        foreach (QuestionnaireDefinition::QUESTIONS[$type] ?? [] as $code => $scale) {
            $fallbackQuestions[] = [
                'name' => $code,
                'text' => QuestionnaireDefinition::QUESTION_TEXTS[$type][$code] ?? $code,
                'scale' => $scale,
            ];
        }

        return [
            'questions' => $fallbackQuestions,
            'scales' => QuestionnaireDefinition::SCALES,
            'demographics' => QuestionnaireDefinition::DEMOGRAPHIC_OPTIONS,
            'suggestion_prompt' => $this->defaultSuggestionPrompt($type),
            'is_suggestion_required' => $type === 'rawat-jalan',
            'source_mode' => 'local_fallback',
        ];
    }

    /**
     * Skala dari CMS menimpa skala lokal bernama sama; skala lokal lain tetap tersedia.
     *
     * @return array<string, list<string>>
     */
    protected function mergeScales(mixed $remoteScales): array
    {
        $scales = QuestionnaireDefinition::SCALES;
        foreach (is_array($remoteScales) ? $remoteScales : [] as $name => $options) {
            $options = $this->stringList($options);
            if ($options !== []) {
                $scales[$name] = $options;
            }
        }

        return $scales;
    }

    /**
     * @return list<string>
     */
    protected function stringList(mixed $values): array
    {
        return is_array($values)
            ? array_values(array_filter($values, fn (mixed $value): bool => is_string($value) && $value !== ''))
            : [];
    }

    /**
     * @param  string  $type  igd | rawat-jalan | rawat-inap (format URL, sama dengan CMS)
     * @param  array  $data  Data tervalidasi dari StoreQuestionnaireRequest
     * @param  list<string>  $questionCodes  Kode pertanyaan dari skema yang dipakai saat validasi
     * @return array{success: bool, message: string}
     */
    public function sendQuestionnaire(string $type, array $data, array $questionCodes): array
    {
        $demographics = [
            'age_group' => $data['age_group'] ?? '',
            'gender' => $data['gender'] ?? '',
            'payment_method' => $data['payment_method'] ?? '',
        ];

        // Allowlist: hidden fields atau metadata tidak menjadi jawaban.
        $ratings = array_intersect_key($data, array_flip($questionCodes));

        $source = in_array($data['source'] ?? null, ['qr_barcode', 'web_public'], true)
            ? (string) $data['source']
            : 'web_public';

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $payload = [
            'questionnaire_type' => $type,
            'demographics' => $demographics,
            'ratings' => $ratings,
            'suggestions' => $data['suggestions'] ?? null,
            'locale' => app()->getLocale(),
            'source' => $source,
            'submitted_at' => now($timezone)->toIso8601String(),
        ];

        $response = $this->cmsApi->submitQuestionnaire($type, $payload);

        if (($response['status'] ?? '') === 'success') {
            return [
                'success' => true,
                'message' => __('Terima kasih atas partisipasi dan penilaian Anda. Setiap masukan sangat berharga dalam membantu kami meningkatkan mutu pelayanan di RS St. Elisabeth Semarang.'),
            ];
        }

        return [
            'success' => false,
            'http_code' => $response['http_code'] ?? 503,
            'errors' => PatientFormErrors::map((array) ($response['errors'] ?? []), $questionCodes),
            'retry_after' => $response['retry_after'] ?? null,
            'message' => $response['message'] ?? __('Terjadi kesalahan saat memproses data kuesioner Anda. Silakan coba beberapa saat lagi.'),
        ];
    }

    protected function defaultSuggestionPrompt(string $type): string
    {
        return match ($type) {
            'rawat-jalan' => 'Apakah ada saran atau masukan yang Anda miliki untuk meningkatkan layanan rawat jalan di rumah sakit kami?',
            'rawat-inap' => 'Apakah ada saran atau masukan yang Anda miliki untuk meningkatkan layanan rawat inap di rumah sakit kami?',
            default => 'Apakah ada saran atau masukan yang Anda miliki untuk meningkatkan layanan di Unit Gawat Darurat kami?',
        };
    }
}
