<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\CrmLeadFeature;
use App\Support\PublicFormInputGuard;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

class StoreCrmLeadWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CrmLeadFeature::isEnabled();
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('Layanan permintaan informasi sedang tidak tersedia saat ini. Silakan hubungi kami melalui WhatsApp.'),
            'errors' => [],
        ], JsonResponse::HTTP_SERVICE_UNAVAILABLE));
    }

    protected function prepareForValidation(): void
    {
        $rawFullName = $this->input('full_name');
        $rawPhone = $this->input('phone_number');
        $rawEmail = $this->input('email');
        $rawMessage = $this->input('message');
        $rawSourceType = $this->input('source_type', 'general');
        $rawSourceId = $this->input('source_id');
        $rawLeadTopicId = $this->input('lead_topic_id');
        $rawUtmSource = $this->input('utm_source');
        $rawUtmCampaign = $this->input('utm_campaign');

        $sourceType = is_string($rawSourceType)
            ? trim(PublicFormInputGuard::stripControlChars($rawSourceType))
            : $rawSourceType;

        $this->merge([
            'full_name' => $this->isScalarText($rawFullName)
                ? PublicFormInputGuard::normalizePersonName((string) $rawFullName)
                : $rawFullName,
            'phone_number' => $this->isScalarText($rawPhone)
                ? PublicFormInputGuard::normalizePhone((string) $rawPhone)
                : $rawPhone,
            'email' => $rawEmail === null
                ? null
                : ($this->isScalarText($rawEmail) ? PublicFormInputGuard::normalizeEmail((string) $rawEmail) : $rawEmail),
            'message' => $this->isScalarText($rawMessage)
                ? PublicFormInputGuard::normalizeMessage((string) $rawMessage)
                : $rawMessage,
            'source_type' => ($sourceType === '' || $sourceType === null) ? 'general' : $sourceType,
            'source_id' => ($rawSourceId !== null && $rawSourceId !== '') ? $rawSourceId : null,
            'lead_topic_id' => ($rawLeadTopicId !== null && $rawLeadTopicId !== '') ? $rawLeadTopicId : null,
            'utm_source' => $rawUtmSource === null
                ? null
                : ($this->isScalarText($rawUtmSource) ? PublicFormInputGuard::normalizeUtm((string) $rawUtmSource) : $rawUtmSource),
            'utm_campaign' => $rawUtmCampaign === null
                ? null
                : ($this->isScalarText($rawUtmCampaign) ? PublicFormInputGuard::normalizeUtm((string) $rawUtmCampaign) : $rawUtmCampaign),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hp_website' => ['nullable', 'max:0'],
            'privacy_consent' => ['accepted'],
            'full_name' => [
                'required',
                'string',
                'min:2',
                'max:150',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidPersonName($value) || PublicFormInputGuard::containsSqlInjectionSignature($value)) {
                        $fail(__("Nama lengkap hanya boleh berisi huruf, spasi, dan tanda baca nama umum (., '-)."));
                    }
                },
            ],
            'phone_number' => [
                'required',
                'string',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidPhone($value)) {
                        $fail(__('Nomor telepon / WhatsApp tidak valid. Sertakan kode area untuk telepon rumah (contoh: 024 8310076) atau kode negara untuk nomor luar negeri (contoh: +65).'));
                    }
                },
            ],
            'email' => [
                'nullable',
                'string',
                'max:150',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidEmail($value)) {
                        $fail(__('Format alamat email tidak valid. Gunakan format seperti nama@domain.com.'));
                    }
                },
            ],
            'message' => [
                'required',
                'string',
                'min:5',
                'max:2000',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && PublicFormInputGuard::containsSqlInjectionSignature($value)) {
                        $fail(__('Input mengandung pola karakter yang tidak diizinkan. Mohon periksa kembali isian Anda.'));
                    }
                },
            ],
            'source_type' => ['required', 'string', 'in:promotion,facility_service,room_facility,general'],
            'source_id' => ['nullable', 'integer', 'min:1'],
            'lead_topic_id' => ['nullable', 'integer', 'min:1'],
            'utm_source' => [
                'nullable',
                'string',
                'max:100',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidUtm($value)) {
                        $fail(__('Parameter sumber kampanye tidak valid.'));
                    }
                },
            ],
            'utm_campaign' => [
                'nullable',
                'string',
                'max:150',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PublicFormInputGuard::isValidUtm($value)) {
                        $fail(__('Parameter nama kampanye tidak valid.'));
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hp_website.max' => __('Permintaan Anda terdeteksi sebagai spam otomatis.'),
            'privacy_consent.accepted' => __('Mohon beri persetujuan penggunaan data agar kami dapat menghubungi Anda.'),
            'full_name.required' => __('Nama lengkap wajib diisi.'),
            'full_name.min' => __('Nama lengkap minimal 2 karakter.'),
            'full_name.max' => __('Nama lengkap maksimal 150 karakter.'),
            'phone_number.required' => __('Nomor telepon / WhatsApp wajib diisi.'),
            'email.max' => __('Alamat email maksimal 150 karakter.'),
            'message.required' => __('Mohon tuliskan pertanyaan atau kebutuhan informasi Anda.'),
            'message.min' => __('Pesan minimal terdiri dari 5 karakter.'),
            'message.max' => __('Pesan maksimal 2000 karakter.'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->ajax()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => __('Data belum dapat diterima. Periksa kembali isian formulir Anda.'),
                'errors' => $validator->errors(),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY));
        }

        parent::failedValidation($validator);
    }

    private function isScalarText(mixed $value): bool
    {
        return is_string($value) || is_int($value) || is_float($value);
    }
}
