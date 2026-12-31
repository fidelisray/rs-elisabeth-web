<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\DoctorApiService;
use App\Services\RegOnlinePoliReferenceService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class StoreDoctorBookingRequest extends FormRequest
{
    /** Sama dengan REGONLINE_MAX_SESSION di resources/js/dokter/dokterService.js. */
    private const MAX_SESSION = 3;

    /** Halaman dokter hanya menawarkan jadwal terdekat (paling jauh 7 hari); sisanya kelonggaran. */
    private const MAX_DAYS_AHEAD = 14;

    /** Formulir dikirim ke tab baru, jadi kesalahan selalu ditampilkan di halaman dokter. */
    protected $redirectRoute = 'dokter.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $today = Carbon::today();

        $rules = [
            'tgl' => [
                'bail',
                'required',
                'string',
                'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->copy()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'kodepoli' => ['required', 'string', 'max:50'],
            'kodedokter' => ['required', 'string', 'max:50'],
            'sesi' => ['required', 'integer', 'between:1,'.self::MAX_SESSION],
        ];

        if ($this->usesPrefill()) {
            $rules['rm'] = ['required', 'string', 'max:30', 'regex:/^[0-9\-]+$/'];
            $rules['dob'] = ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today->toDateString()];
            $rules['wa'] = ['required', 'string', 'max:25', 'regex:/^[0-9+\-\s]+$/'];
            $rules['cb'] = ['nullable', 'string', 'in:PERSONAL,ASURANSI'];
        }

        return $rules;
    }

    /**
     * Pastikan jadwal yang akan ditandatangani benar-benar ditawarkan rumah sakit.
     *
     * Bila daftar jadwal atau referensi poli belum tersedia, booking tetap diteruskan: pasien tidak
     * boleh terhalang gangguan SIMRS, dan RegOnline masih menampilkan jadwalnya sendiri.
     *
     * @return array<int, Closure>
     */
    public function after(DoctorApiService $doctors, RegOnlinePoliReferenceService $clinics): array
    {
        return [
            function (Validator $validator) use ($doctors, $clinics): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $clinicCode = trim((string) $this->input('kodepoli'));
                $activeClinicCodes = $clinics->getActivePoliCodes();
                $isScheduled = $doctors->hasRoutineSchedule(
                    trim((string) $this->input('kodedokter')),
                    $clinicCode,
                    Carbon::parse((string) $this->input('tgl'))->dayOfWeekIso,
                    (int) $this->input('sesi'),
                );

                if ($activeClinicCodes === null || $isScheduled === null) {
                    Log::warning('Jadwal booking tidak dapat diverifikasi; diteruskan ke RegOnline apa adanya.', [
                        'active_clinics_available' => $activeClinicCodes !== null,
                        'doctor_schedules_available' => $isScheduled !== null,
                    ]);
                }

                $isInactiveClinic = $activeClinicCodes !== null && ! in_array($clinicCode, $activeClinicCodes, true);
                if ($isInactiveClinic || $isScheduled === false) {
                    $validator->errors()->add('jadwal', __('Jadwal yang Anda pilih tidak tersedia lagi. Silakan pilih jadwal lain dari daftar dokter.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $invalidSchedule = __('Jadwal yang Anda pilih tidak valid. Silakan pilih jadwal kembali dari daftar dokter.');

        return [
            'tgl.*' => $invalidSchedule,
            'kodepoli.*' => $invalidSchedule,
            'kodedokter.*' => $invalidSchedule,
            'sesi.*' => $invalidSchedule,
            'rm.*' => __('Nomor rekam medis hanya boleh berisi angka dan tanda hubung.'),
            'dob.*' => __('Tanggal lahir tidak valid.'),
            'wa.*' => __('Nomor WhatsApp / telepon tidak valid.'),
            'cb.*' => __('Jenis pembayaran tidak valid.'),
        ];
    }

    public function usesPrefill(): bool
    {
        return $this->boolean('use_prefill')
            || $this->filled('rm')
            || $this->filled('dob')
            || $this->filled('wa');
    }

    /**
     * Data yang dienkripsi ke tautan RegOnline.
     *
     * @return array<string, int|string>
     */
    public function regOnlinePayload(): array
    {
        $payload = [
            'tgl' => $this->validated('tgl'),
            'kodepoli' => $this->validated('kodepoli'),
            'kodedokter' => $this->validated('kodedokter'),
            'sesi' => (int) $this->validated('sesi'),
        ];

        if ($this->usesPrefill()) {
            $payload['rm'] = trim($this->validated('rm'));
            $payload['dob'] = $this->validated('dob');
            $payload['wa'] = trim($this->validated('wa'));

            if (filled($this->validated('cb'))) {
                $payload['cb'] = $this->validated('cb');
            }
        }

        return $payload;
    }
}
