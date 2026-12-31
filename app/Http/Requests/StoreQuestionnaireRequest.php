<?php

namespace App\Http\Requests;

use App\Services\QuestionnaireService;
use App\Support\QuestionnaireDefinition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionnaireRequest extends FormRequest
{
    /** @var ?array<string, mixed> */
    private ?array $unitSchema = null;

    /**
     * Skema yang sama dengan yang dipakai untuk menampilkan formulir, agar jawaban pasien
     * atas pertanyaan yang diubah di CMS tidak ditolak.
     *
     * @return array<string, mixed>
     */
    private function unitSchema(): array
    {
        return $this->unitSchema ??= app(QuestionnaireService::class)->resolveUnitSchema($this->getQuestionnaireType());
    }

    /**
     * @return list<string>
     */
    public function questionCodes(): array
    {
        return array_column($this->unitSchema()['questions'], 'name');
    }

    public function authorize(): bool
    {
        return true;
    }

    public function getQuestionnaireType(): string
    {
        $name = $this->route()?->getName() ?? '';
        foreach (array_keys(QuestionnaireDefinition::QUESTIONS) as $type) {
            if ($name === 'questionnaire.'.$type.'.store') {
                return $type;
            }
        }

        return '';
    }

    public function rules(): array
    {
        $type = $this->getQuestionnaireType();
        $schema = $this->unitSchema();
        $rules = [
            'hp_website' => ['nullable', 'size:0'],
            'questionnaire_type' => ['nullable', 'string', Rule::in([$type])],
            'source' => ['nullable', 'string', Rule::in(['qr_barcode', 'web_public'])],
            'age_group' => ['required', Rule::in($schema['demographics']['age_groups'])],
            'gender' => ['required', Rule::in($schema['demographics']['genders'])],
            'payment_method' => ['required', Rule::in($schema['demographics']['payments'])],
            'suggestions' => $schema['is_suggestion_required']
                ? ['required', 'string', 'min:3', 'max:3000']
                : ['nullable', 'string', 'max:3000'],
        ];
        foreach ($schema['questions'] as $question) {
            $rules[$question['name']] = ['required', 'string', Rule::in($schema['scales'][$question['scale']])];
        }

        return $rules;
    }

    public function messages(): array
    {
        $type = $this->getQuestionnaireType();
        $schema = $this->unitSchema();
        $meta = QuestionnaireDefinition::fieldMetadata($type, $schema['suggestion_prompt'], $schema['questions']);

        $messages = [
            'hp_website.size' => __('Terdeteksi aktivitas bot yang tidak valid.'),
            'age_group.required' => __('Pertanyaan :code (:question) - :reason', [
                'code' => 'A',
                'question' => $meta['age_group']['text'] ?? __('Berapakah usia anda?'),
                'reason' => __('Mohon pilih kelompok usia Anda.'),
            ]),
            'gender.required' => __('Pertanyaan :code (:question) - :reason', [
                'code' => 'B',
                'question' => $meta['gender']['text'] ?? __('Apakah jenis kelamin anda?'),
                'reason' => __('Mohon pilih jenis kelamin Anda.'),
            ]),
            'payment_method.required' => __('Pertanyaan :code (:question) - :reason', [
                'code' => 'C',
                'question' => $meta['payment_method']['text'] ?? __('Cara Bayar'),
                'reason' => __('Mohon pilih cara bayar yang Anda gunakan.'),
            ]),
            'suggestions.required' => __(':section (:question) - :reason', [
                'section' => __('Saran & Masukan'),
                'question' => $meta['suggestions']['text'] ?? __('Saran & Masukan'),
                'reason' => QuestionnaireDefinition::suggestionRequiredReason($type),
            ]),
            'suggestions.min' => __(':section - :reason', [
                'section' => __('Saran & Masukan'),
                'reason' => __('Saran atau masukan minimal memuat :min karakter.'),
            ]),
            'suggestions.max' => __(':section - :reason', [
                'section' => __('Saran & Masukan'),
                'reason' => __('Saran atau masukan tidak boleh melebihi :max karakter.'),
            ]),
        ];

        $idx = 1;
        foreach ($this->questionCodes() as $code) {
            $numStr = (string) $idx;
            $questionText = $meta[$code]['text'] ?? $code;
            $messages["{$code}.required"] = __('Pertanyaan :number (:question) - :reason', [
                'number' => $numStr,
                'question' => $questionText,
                'reason' => __('Mohon pilih salah satu penilaian pada pertanyaan ini.'),
            ]);
            $messages["{$code}.in"] = __('Pertanyaan :number (:question) - :reason', [
                'number' => $numStr,
                'question' => $questionText,
                'reason' => __('Pilihan jawaban tidak valid.'),
            ]);
            $idx++;
        }

        $messages['*.required'] = __('Mohon berikan penilaian pada seluruh butir pertanyaan kuesioner.');
        $messages['*.in'] = __('Pilihan jawaban tidak valid.');

        return $messages;
    }
}
