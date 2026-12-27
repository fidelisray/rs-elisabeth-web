<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

class DoctorApiService
{
    /**
     * Create a new class instance.
     */
    protected string $baseUrl;

    protected string $medinEndpoint;

    // protected string $apiKey;
    protected string $consId;

    protected string $secretKey;

    protected int $timeout;

    protected const TOKEN_CACHE_KEY = null;

    protected const CIRCUIT_FAILURES_KEY = 'rsapi:circuit:failures';

    protected const CIRCUIT_OPEN_UNTIL_KEY = 'rsapi:circuit:open_until';

    protected const CIRCUIT_LAST_LOG_KEY = 'rsapi:circuit:last_log_at';

    protected const DOCTORS_LIST_KEY = 'all_doctors_list';

    protected const DOCTORS_REFRESHED_AT_KEY = 'all_doctors_refreshed_at';

    protected const DOCTORS_REFRESH_LOCK_KEY = 'all_doctors_refresh';
    // protected const TOKEN_CACHE_KEY = 'hospital_api_token';

    protected function decodeData(mixed $data): mixed
    {
        return is_string($data) ? json_decode($data) : $data;
    }

    public function __construct()
    {
        $this->baseUrl = config('rsapi.base_url') ?? '';
        $this->medinEndpoint = config('rsapi.medin_endpoint') ?? '';
        // $this->apiKey = config('rsapi.api_key');
        $this->consId = config('rsapi.medin_consid') ?? '';
        $this->secretKey = config('rsapi.medin_secretkey') ?? '';
        $this->timeout = (int) config('rsapi.timeout', 5);
    }

    protected function apiRequest(): PendingRequest
    {
        if (! config('rsapi.enabled', true)) {
            throw new \RuntimeException('RS API dinonaktifkan pada environment ini.');
        }
        // $token = $this->getValidToken();

        // dd($token);

        $consid = $this->consId;
        $secretKey = $this->secretKey;

        $tStamp = strval(time()); // Unix timestamp — strtotime('1970-01-01') selalu 0
        $signature = hash_hmac('sha256', $tStamp.$consid, $secretKey, true);
        $encodedSignature = base64_encode($signature);

        return Http::withHeaders([
            // 'Authorization' => 'Bearer ' . $this->apiKey,
            'X-Cons-ID' => $consid,
            'X-Timestamp' => $tStamp,
            'X-Signature' => $encodedSignature,
            'Accept' => 'application/json',
        ])->timeout($this->timeout)
            ->connectTimeout(3)
            ->retry(2, 100, function ($exception, $request) {
                return $exception instanceof \Throwable
                    || ($request->response() && $request->response()->serverError());
            }, throw: false);
    }

    protected function circuitFailureThreshold(): int
    {
        return max(1, (int) config('rsapi.circuit_breaker.failure_threshold', 2));
    }

    protected function circuitCooldownSeconds(): int
    {
        return max(5, (int) config('rsapi.circuit_breaker.cooldown_seconds', 60));
    }

    public function isCircuitOpen(): bool
    {
        $openUntil = (int) Cache::get(self::CIRCUIT_OPEN_UNTIL_KEY, 0);

        return $openUntil > Carbon::now()->getTimestamp();
    }

    protected function recordApiSuccess(): void
    {
        Cache::forget(self::CIRCUIT_FAILURES_KEY);
        Cache::forget(self::CIRCUIT_OPEN_UNTIL_KEY);
    }

    protected function recordApiFailure(string $context, ?string $detail = null): void
    {
        $now = Carbon::now()->getTimestamp();
        $threshold = $this->circuitFailureThreshold();
        $cooldown = $this->circuitCooldownSeconds();

        $failures = (int) Cache::get(self::CIRCUIT_FAILURES_KEY, 0) + 1;
        Cache::put(self::CIRCUIT_FAILURES_KEY, $failures, max($cooldown * 2, 120));

        if ($failures >= $threshold) {
            Cache::put(self::CIRCUIT_OPEN_UNTIL_KEY, $now + $cooldown, $cooldown + 10);

            $lastLoggedAt = (int) Cache::get(self::CIRCUIT_LAST_LOG_KEY, 0);
            if (($now - $lastLoggedAt) >= $cooldown) {
                Cache::put(self::CIRCUIT_LAST_LOG_KEY, $now, $cooldown + 10);
                Log::error('SIMRS API circuit breaker terbuka sementara.', [
                    'context' => $context,
                    'failures' => $failures,
                    'cooldown_seconds' => $cooldown,
                    'detail' => $detail,
                ]);
            }
        }
    }

    /**
     * Ambil daftar unit layanan dari SIMRS dengan cache dan circuit breaker.
     */
    public function getDaftarUnits(array $filters = []): array
    {
        $cacheKey = 'units_'.md5(serialize($filters));
        $ttl = (int) config('rsapi.cache_ttl.units', 3600);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        if ($this->isCircuitOpen()) {
            return [];
        }

        try {
            $response = $this->apiRequest()
                ->get("{$this->baseUrl}{$this->medinEndpoint}/api/reference/master/lst_hsu");

            if ($response->successful()) {
                $this->recordApiSuccess();
                $data = $this->decodeData($response->json('Data'));
                $normalized = is_array($data) ? $data : [];
                if (! empty($normalized)) {
                    Cache::put($cacheKey, $normalized, $ttl);
                }

                return $normalized;
            }

            $this->recordApiFailure('getDaftarUnits', 'HTTP '.$response->status());
            Log::warning('API dokter gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        } catch (\Throwable $e) {
            $this->recordApiFailure('getDaftarUnits', $e->getMessage());
            Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);

            return [];
        }
    }

    // public function getDaftarDokter(array $filters = []): array
    // {
    //     $cacheKey = 'dokter_' . md5(serialize($filters));
    //     $ttl      = config('rsapi.cache_ttl.dokter');

    //     return Cache::remember($cacheKey, $ttl, function () use ($filters) {
    //         try {
    //             $response = $this->apiRequest()
    //                 ->get("{$this->baseUrl}{$this->medinEndpoint}/api/physician/list/doctor-schedule/PL-02");

    //             // Dump struktur response, lalu stop eksekusi
    //             // dd($response->json());

    //             if ($response->successful()) {
    //                 return $response->json('Data', []);
    //             }

    //             Log::warning('API dokter gagal', [
    //                 'status' => $response->status(),
    //                 'body'   => $response->body(),
    //             ]);
    //             return [];

    //         } catch (\Exception $e) {
    //             Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);
    //             return [];
    //         }
    //     });
    // }

    public function getDaftarDokterByUnitId(string $id): array
    {
        $cacheKey = 'dokterUnitId_'.$id;
        $ttl = (int) config('rsapi.cache_ttl.dokter', 3600);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        if ($this->isCircuitOpen()) {
            return [];
        }

        try {
            $response = $this->apiRequest()
                ->get("{$this->baseUrl}{$this->medinEndpoint}/api/physician/list/doctor-schedule/{$id}");

            if ($response->successful()) {
                $this->recordApiSuccess();
                $data = $this->decodeData($response->json('Data'));
                $normalized = is_array($data) ? $data : [];
                if (! empty($normalized)) {
                    Cache::put($cacheKey, $normalized, $ttl);
                }

                return $normalized;
            }

            $this->recordApiFailure('getDaftarDokterByUnitId', 'HTTP '.$response->status());
            Log::warning('API dokter gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        } catch (\Throwable $e) {
            $this->recordApiFailure('getDaftarDokterByUnitId', $e->getMessage());
            Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function getDaftarSpesialisasi(bool $forceRefresh = false): array
    {
        $cacheKey = 'specialty_list_';
        $fallbackKey = 'specialty_list_fallback';
        $ttl = (int) config('rsapi.cache_ttl.specialty', 3600);

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ! empty($cached)) {
                return $cached;
            }

            if ($this->isCircuitOpen()) {
                $fallback = Cache::get($fallbackKey, []);

                return is_array($fallback) ? $fallback : [];
            }
        }

        try {
            $response = $this->apiRequest()
                ->get("{$this->baseUrl}{$this->medinEndpoint}/api/reference/master/lst_spc");

            if ($response->successful()) {
                $this->recordApiSuccess();
                $data = $this->decodeData($response->json('Data')) ?? [];
                if (! is_array($data)) {
                    $data = [];
                }
                if (! empty($data)) {
                    Cache::put($cacheKey, $data, $ttl);
                    Cache::forever($fallbackKey, $data);

                    return $data;
                }
            }

            $this->recordApiFailure('getDaftarSpesialisasi', 'HTTP '.$response->status());
            Log::warning('API dokter gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            $this->recordApiFailure('getDaftarSpesialisasi', $e->getMessage());
            Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);
        }

        $fallback = Cache::get($fallbackKey, []);
        if (is_array($fallback) && ! empty($fallback)) {
            Cache::put($cacheKey, $fallback, min(max($ttl, 60), 300));

            return $fallback;
        }

        return [];
    }

    public function getCachedSpesialisasi(): array
    {
        $cached = Cache::get('specialty_list_');
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        return $this->getDaftarSpesialisasi();
    }

    public function getCachedUnits(array $filters = []): array
    {
        $cacheKey = 'units_'.md5(serialize($filters));

        return Cache::get($cacheKey, []);
    }

    public function getDokterBySpesialisasi(string $specialtyCode, bool $forceRefresh = false): array
    {
        $cacheKey = 'doctor_specialty_'.$specialtyCode;
        $ttl = (int) config('rsapi.cache_ttl.dokter_by_speciality', 3600);

        // Saat dipaksa, cache lama baru ditimpa setelah data segar berhasil didapat.
        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ($cached['Success'] ?? false) === true) {
                return $cached;
            }

            if ($this->isCircuitOpen()) {
                return [
                    'Success' => false,
                    'Message' => 'Layanan jadwal SIMRS sedang dalam masa jeda pemulihan (circuit breaker aktif).',
                ];
            }
        }

        try {
            $encodedCode = rawurlencode($specialtyCode);
            $response = $this->apiRequest()
                ->get("{$this->baseUrl}{$this->medinEndpoint}/api/paramedicschedule/base/list/specialty/{$encodedCode}");

            if ($response->successful()) {
                $this->recordApiSuccess();
                $status = $response->json('Status');
                $rawData = $response->json('Data');

                // Jika spesialisasi belum memiliki dokter terdaftar di HIS
                if ($status === 'NOT FOUND' || $rawData === null || $rawData === '') {
                    $emptyResult = [
                        'Success' => true,
                        'LeaveSchedule' => [],
                        'ScheduleByDate' => [],
                        'ScheduleRoutine' => [],
                    ];
                    $this->storeSpecialtySchedule($specialtyCode, $emptyResult, $ttl);

                    return $emptyResult;
                }

                $data = $this->decodeData($rawData);
                if (! is_object($data) || ! is_array($data->ScheduleRoutine ?? null)) {
                    return ['Success' => false, 'Message' => 'Struktur jadwal tidak valid.'];
                }

                $responseData = [
                    'Success' => true,
                    'LeaveSchedule' => $data?->LeaveSchedule ?? [],
                    'ScheduleByDate' => $data?->ScheduleByDate ?? [],
                    'ScheduleRoutine' => $data?->ScheduleRoutine ?? [],
                ];
                $this->storeSpecialtySchedule($specialtyCode, $responseData, $ttl);

                return $responseData;
            }

            $this->recordApiFailure('getDokterBySpesialisasi', 'HTTP '.$response->status());
            Log::warning('API dokter gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'Success' => false,
                'Message' => 'Data gagal diambil dari API Medin -request DokterBySpesialisasi',
            ];
        } catch (\Throwable $e) {
            $this->recordApiFailure('getDokterBySpesialisasi', $e->getMessage());
            Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);

            return [
                'Success' => false,
                'Message' => 'Gagal connect ke API RS -request DokterBySpesialisasi',
            ];
        }
    }

    /**
     * Simpan jadwal sebuah spesialisasi beserta salinan cadangan yang berlaku lebih lama.
     *
     * @param  array<string, mixed>  $schedule
     */
    protected function storeSpecialtySchedule(string $specialtyCode, array $schedule, int $ttl): void
    {
        Cache::put('doctor_specialty_'.$specialtyCode, $schedule, $ttl);
        Cache::put($this->specialtyLastGoodKey($specialtyCode), $schedule, $this->doctorsStaleTtl());
    }

    protected function specialtyLastGoodKey(string $specialtyCode): string
    {
        return 'doctor_specialty_last_good_'.$specialtyCode;
    }

    protected function doctorsStaleTtl(): int
    {
        return max(60, (int) config('rsapi.cache_ttl.doctors_stale', 86400));
    }

    /**
     * Ambil semua dokter dari seluruh specialty code,
     * hasil merge disimpan di cache terpisah.
     *
     * Spesialisasi yang gagal diambil memakai jadwal terakhirnya (paling lama 24 jam),
     * sehingga gangguan sebagian tidak menghilangkan dokter dari halaman.
     */
    public function fetchAndCacheAllDokter(bool $forceRefresh = false): int
    {
        if (! config('rsapi.enabled', true)) {
            return 0;
        }

        $blacklist = config('rsapi.blacklist_specialties', []);
        $delay = config('rsapi.fetch_delay_microseconds', 150000);

        // Ambil specialty codes secara dinamis dari API
        $spesialisasiList = [];

        foreach ($this->getDaftarSpesialisasi($forceRefresh) as $items) {
            $code = ((array) $items)['Code'] ?? null;
            if (is_string($code) && $code !== '' && ! in_array($code, $blacklist, true)) {
                $spesialisasiList[] = $code;
            }
        }

        if (empty($spesialisasiList)) {
            Log::error('Gagal fetch daftar spesialisasi, fetchAndCacheAllDokter dibatalkan.');

            return 0;
        }

        $allDoctors = [];
        $failed = [];
        $simrsIsDown = false;

        foreach ($spesialisasiList as $code) {
            try {
                $data = $simrsIsDown ? [] : $this->getDokterBySpesialisasi($code, $forceRefresh);

                $isFresh = ($data['Success'] ?? false) && is_array($data['ScheduleRoutine'] ?? null);
                if (! $isFresh) {
                    $failed[] = $code;
                    // Mode paksa menembus circuit breaker, jadi hentikan sendiri bila SIMRS mati di tengah jalan.
                    $simrsIsDown = $simrsIsDown || ($forceRefresh && $this->isCircuitOpen());
                    $data = Cache::get($this->specialtyLastGoodKey($code));
                }

                if (! empty($data['ScheduleRoutine']) && is_array($data['ScheduleRoutine'])) {
                    foreach ($data['ScheduleRoutine'] as $item) {
                        $itemArray = is_object($item) ? (array) $item : $item;
                        $itemArray['SpecialityCode'] = $code;
                        $allDoctors[] = $itemArray;
                    }
                }
            } catch (\Exception $e) {
                $failed[] = $code;
                $isFresh = false;
                Log::warning("Gagal fetch specialty {$code}", ['exception_type' => get_class($e)]);
            }

            if ($isFresh && $delay > 0) {
                usleep($delay);
            }
        }

        if ($allDoctors === [] || count($failed) === count($spesialisasiList)) {
            Log::error('Warm-up dokter gagal total: tidak ada data dokter yang berhasil ditarik.', [
                'failed_specialties' => $failed,
            ]);

            return 0;
        }

        if ($failed !== []) {
            Log::warning('Warm-up dokter selesai dengan beberapa spesialisasi gagal; jadwal terakhirnya dipakai.', [
                'failed_specialties' => $failed,
                'total_doctors_cached' => count($allDoctors),
            ]);
        }

        $ttl = $this->doctorsStaleTtl();
        Cache::put(self::DOCTORS_LIST_KEY, $allDoctors, $ttl);
        Cache::put(self::DOCTORS_REFRESHED_AT_KEY, Carbon::now()->getTimestamp(), $ttl);
        Cache::put('all_doctors_grouped', collect($allDoctors)
            ->groupBy('SpecialityCode')
            ->toArray(), $ttl);

        return count($allDoctors);
    }

    /**
     * Daftar seluruh jadwal dokter, dibaca dari cache yang sama dengan hasil warm-up terjadwal.
     *
     * Daftar yang sudah lewat masa segarnya tetap langsung dikirim, lalu disegarkan setelah respons
     * selesai. Hanya cache kosong yang membuat pengunjung menunggu, dan hanya satu proses yang menarik
     * data dari SIMRS pada satu waktu.
     *
     * @return array<int, array<string, mixed>> kosong bila data belum pernah berhasil ditarik
     */
    public function getAllDoctors(): array
    {
        $cached = $this->cachedDoctorsList();
        if ($cached !== []) {
            if (! $this->isDoctorsListFresh()) {
                defer(fn () => $this->refreshStaleDoctorsList(), self::DOCTORS_REFRESH_LOCK_KEY);
            }

            return $cached;
        }

        try {
            return Cache::lock(self::DOCTORS_REFRESH_LOCK_KEY, 120)->block(5, function (): array {
                if ($this->cachedDoctorsList() === []) {
                    $this->fetchAndCacheAllDokter();
                }

                return $this->cachedDoctorsList();
            });
        } catch (LockTimeoutException) {
            return [];
        }
    }

    /**
     * Cocokkan pilihan pasien dengan daftar jadwal rutin di cache, tanpa memanggil SIMRS.
     *
     * Nomor sesi dihitung dengan cara yang sama seperti preprocessingApiData() di dokterService.js.
     *
     * @param  int  $dayNumber  1 = Senin sampai 7 = Minggu
     * @return ?bool null bila daftar jadwal belum tersedia sehingga tidak bisa dipastikan
     */
    public function hasRoutineSchedule(string $paramedicCode, string $serviceUnitCode, int $dayNumber, int $session): ?bool
    {
        $schedules = $this->cachedDoctorsList();
        if ($schedules === []) {
            return null;
        }

        foreach ($schedules as $schedule) {
            if (trim((string) ($schedule['ParamedicCode'] ?? '')) === $paramedicCode
                && trim((string) ($schedule['ServiceUnitCode'] ?? '')) === $serviceUnitCode
                && (int) ($schedule['DayNumber'] ?? 0) === $dayNumber
                && in_array($session, $this->sessionNumbers($schedule), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $schedule
     * @return list<int>
     */
    protected function sessionNumbers(array $schedule): array
    {
        $timeSlots = $schedule['ListTimeSchedule'] ?? null;
        if (is_array($timeSlots) && $timeSlots !== []) {
            return array_map(
                static fn (mixed $slot, int $index): int => (int) (((array) $slot)['Session'] ?? $index + 1),
                array_values($timeSlots),
                range(0, count($timeSlots) - 1)
            );
        }

        $operationalTime = trim((string) ($schedule['OperationalTimeName'] ?? ''));

        return $operationalTime === '' ? [] : range(1, count(explode('|', $operationalTime)));
    }

    protected function refreshStaleDoctorsList(): void
    {
        Cache::lock(self::DOCTORS_REFRESH_LOCK_KEY, 120)->get(function (): void {
            if (! $this->isDoctorsListFresh()) {
                $this->fetchAndCacheAllDokter();
            }
        });
    }

    protected function isDoctorsListFresh(): bool
    {
        $refreshedAt = (int) Cache::get(self::DOCTORS_REFRESHED_AT_KEY, 0);

        return $refreshedAt + (int) config('rsapi.cache_ttl.doctors_fresh', 3600) > Carbon::now()->getTimestamp();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function cachedDoctorsList(): array
    {
        $cached = Cache::get(self::DOCTORS_LIST_KEY);

        return is_array($cached) ? $cached : [];
    }

    // public function getDokterBySpesialisasi(string $specialtyCode): array
    // {
    //     $cacheKey = 'specialty_' . $specialtyCode;
    //     $ttl      = config('rsapi.cache_ttl.specialty');

    //     return Cache::remember($cacheKey, $ttl, function () use($specialtyCode) {
    //         try {
    //             $response = $this->apiRequest()
    //                 ->get("{$this->baseUrl}{$this->medinEndpoint}/api/paramedic/schedule/specialty/{$specialtyCode}");

    //             if ($response->successful()) {

    //                 $data = json_decode($response->json('Data'));

    //                 $response_data = [
    //                     "LeaveSchedule" => $data->LeaveSchedule,
    //                     "ScheduleByDate" => $data->ScheduleByDate,
    //                     "ScheduleRoutine" => $data->ScheduleRoutine,
    //                 ];

    //                 return $response_data;
    //             }

    //             Log::warning('API dokter gagal', [
    //                 'status' => $response->status(),
    //                 'body'   => $response->body(),
    //             ]);
    //             return [$response->status(), $response->body()];

    //         } catch (\Exception $e) {
    //             Log::error('Gagal connect ke API RS', ['error' => $e->getMessage()]);
    //             return ["Gagal conncect ke API RS -request DaftarDokterByUnitId"];
    //         }
    //     });
    // }
}
