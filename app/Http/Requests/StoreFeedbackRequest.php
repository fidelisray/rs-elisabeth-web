<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\PublicFormInputGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeedbackRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const RELATIONS = [
        'Diri Sendiri',
        'Orang Tua',
        'Suami/Istri',
        'Saudara Kandung',
        'Anak Kandung',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Pelayanan Medis (Tindakan medis, penegakan diagnosis, penundaan pelayanan, dll)',
        'Pelayanan Non Medis (Prosedur pendaftaran, pembayaran, klaim asuransi, dll)',
        'Fasilitas & Sarana Prasarana',
        'Tarif dan biaya pemeriksaan',
        'Etika dan perilaku petugas',
        'Lainnya',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawReporter = $this->input('reporter_name');
        $rawPatient = $this->input('patient_name');
        $rawPhone = $this->input('phone_number');
        $rawRelationOther = $this->input('relation_other');
        $rawCategoryOther = $this->input('category_other');
        $rawDetail = $this->input('complaint_detail');
        $rawSolution = $this->input('expected_solution');

        $this->merge([
            'reporter_name' => $this->isScalarText($rawReporter)
                ? PublicFormInputGuard::normalizePersonName((string) $rawReporter)
                : $rawReporter,
            'patient_name' => $this->isScalarText($rawPatient)
                ? PublicFormInputGuard::normalizePersonName((string) $rawPatient)
                : $rawPatient,
            'phone_number' => $this->isScalarText($rawPhone)
                ? PublicFormInputGuard::normalizePhone((string) $rawPhone)
                : $rawPhone,
            'relation_other' => $rawRelationOther === null
                ? null
                : ($this->isScalarText($rawRelationOther) ? $this->nullableNormalizedName((string) $rawRelationOther) : $rawRelationOther),
            'category_other' => $rawCategoryOther === null
                ? null
                : ($this->isScalarText($rawCategoryOther) ? $this->nullableNormalizedName((string) $rawCategoryOther) : $rawCategoryOther),
            'complaint_detail' => $this->isScalarText($rawDetail)
                ? PublicFormInputGuard::normalizeMessage((string) $rawDetail)
                : $rawDetail,
            'expected_solution' => $this->isScalarText($rawSolution)
                ? PublicFormInputGuard::normalizeMessage((string) $rawSolution)
                : $rawSolution,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $personNameRule = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! PublicFormInputGuard::isValidPersonName($value) || PublicFormInputGuard::containsSqlInjectionSignature($value)) {
                $fail(__("Nama hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-)."));
            }
        };

        $shortLabelRule = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! PublicFormInputGuard::isValidShortLabel($value)) {
                $fail(__('Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.'));
            }
        };

        $sqlGuardRule = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && PublicFormInputGuard::containsSqlInjectionSignature($value)) {
                $fail(__('Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.'));
            }
        };

        return [
            'hp_website' => ['nullable', 'max:0'],
            'reporter_name' => ['required', 'string', 'min:2', 'max:150', $personNameRule],
            'relation_to_patient' => ['required', 'string', Rule::in(self::RELATIONS)],
            'relation_other' => ['required_if:relation_to_patient,Lainnya', 'nullable', 'string', 'max:100', $shortLabelRule],
            'patient_name' => ['required', 'string', 'min:2', 'max:150', $personNameRule],
            'phone_number' => [
                'required',
                'string',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidPhone($value)) {
                        $fail(__('Nomor telepon / WhatsApp tidak valid. Sertakan kode area untuk telepon rumah (contoh: 024 8310076) atau kode negara untuk nomor luar negeri (contoh: +65).'));
                    }
                },
            ],
            'complaint_categories' => ['required', 'array', 'min:1'],
            'complaint_categories.*' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'category_other' => ['nullable', 'string', 'max:150', $shortLabelRule],
            'complaint_detail' => ['required', 'string', 'min:10', 'max:3000', $sqlGuardRule],
            'expected_solution' => ['required', 'string', 'min:5', 'max:1500', $sqlGuardRule],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hp_website.max' => __('Permintaan Anda terdeteksi sebagai spam otomatis.'),
            'reporter_name.required' => __('Nama pelapor wajib diisi.'),
            'reporter_name.min' => __('Nama pelapor minimal 2 karakter.'),
            'relation_to_patient.required' => __('Hubungan dengan pasien wajib dipilih.'),
            'relation_other.required_if' => __('Mohon sebutkan jenis hubungan lainnya dengan pasien.'),
            'patient_name.required' => __('Nama pasien wajib diisi.'),
            'patient_name.min' => __('Nama pasien minimal 2 karakter.'),
            'phone_number.required' => __('Nomor telepon / WhatsApp wajib diisi.'),
            'complaint_categories.required' => __('Mohon pilih minimal satu kategori keluhan.'),
            'complaint_categories.min' => __('Mohon pilih minimal satu kategori keluhan.'),
            'complaint_detail.required' => __('Mohon jelaskan rincian keluhan Anda.'),
            'complaint_detail.min' => __('Penjelasan keluhan minimal 10 karakter agar informasi dapat dipahami dengan baik.'),
            'expected_solution.required' => __('Mohon tuliskan solusi yang Anda harapkan dari rumah sakit.'),
            'expected_solution.min' => __('Harapan solusi minimal 5 karakter.'),
        ];
    }

    private function isScalarText(mixed $value): bool
    {
        return is_string($value) || is_int($value) || is_float($value);
    }

    private function nullableNormalizedName(string $value): ?string
    {
        $normalized = PublicFormInputGuard::normalizePersonName($value);

        return $normalized !== '' ? $normalized : null;
    }
}
