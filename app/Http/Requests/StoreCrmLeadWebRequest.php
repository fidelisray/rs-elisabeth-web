<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

class StoreCrmLeadWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitizedPhone = preg_replace('/[^0-9+]/', '', (string) $this->input('phone_number', ''));
        $rawSourceType = trim((string) $this->input('source_type', 'general'));
        $rawSourceId = $this->input('source_id');
        $rawEmail = trim((string) $this->input('email', ''));

        $this->merge([
            'full_name' => trim((string) $this->input('full_name', '')),
            'phone_number' => is_string($sanitizedPhone) ? $sanitizedPhone : '',
            'email' => $rawEmail !== '' ? $rawEmail : null,
            'message' => trim((string) $this->input('message', '')),
            'source_type' => $rawSourceType !== '' ? $rawSourceType : 'general',
            'source_id' => ($rawSourceId !== null && $rawSourceId !== '') ? $rawSourceId : null,
            'utm_source' => ($utmSrc = trim((string) $this->input('utm_source', ''))) !== '' ? $utmSrc : null,
            'utm_campaign' => ($utmCmp = trim((string) $this->input('utm_campaign', ''))) !== '' ? $utmCmp : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hp_website' => ['nullable', 'max:0'],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone_number' => ['required', 'string', 'min:10', 'max:15', 'regex:/^\+?[0-9]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'source_type' => ['required', 'string', 'in:promotion,facility_service,room_facility,general'],
            'source_id' => ['nullable', 'integer', 'min:1'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hp_website.max' => __('Permintaan Anda terdeteksi sebagai spam otomatis.'),
            'full_name.required' => __('Nama lengkap wajib diisi.'),
            'full_name.min' => __('Nama lengkap minimal 2 karakter.'),
            'phone_number.required' => __('Nomor telepon / WhatsApp wajib diisi.'),
            'phone_number.min' => __('Nomor telepon minimal terdiri dari 10 digit.'),
            'phone_number.max' => __('Nomor telepon maksimal terdiri dari 15 digit.'),
            'phone_number.regex' => __('Format nomor telepon tidak valid.'),
            'email.email' => __('Format alamat email tidak valid.'),
            'message.required' => __('Mohon tuliskan pertanyaan atau kebutuhan informasi Anda.'),
            'message.min' => __('Pesan minimal terdiri dari 5 karakter.'),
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
}
