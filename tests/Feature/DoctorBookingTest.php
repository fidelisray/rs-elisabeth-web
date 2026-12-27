<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\DoctorApiService;
use App\Services\RegOnlinePoliReferenceService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DoctorBookingTest extends TestCase
{
    private const SECRET = 'kunci-uji-regonline';

    protected function setUp(): void
    {
        parent::setUp();

        // Senin, 28 Desember 2026
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));

        config([
            'app.locale' => 'id',
            'cache.default' => 'array',
            'rsapi.enabled' => true,
            'rsapi.base_url' => 'http://simrs.test',
            'rsapi.medin_endpoint' => '/medin',
            'rsapi.fetch_delay_microseconds' => 0,
            'rsapi.blacklist_specialties' => [],
            'cms_api.base_url' => 'http://cms.local.test/api/v1/cms',
            'thematic_ui.cms_enabled' => false,
            'services.regonline.base_url' => 'https://regonline.example.test',
            'services.regonline.encryption_key' => self::SECRET,
            'services.regonline.token_ttl' => 600,
        ]);

        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/lst_spc')) {
                return Http::response(['Data' => json_encode([['Code' => 'KSM-01', 'Name' => 'Penyakit Dalam']])], 200);
            }
            if (str_contains($request->url(), '/list/specialty/')) {
                return Http::response(['Status' => 'OK', 'Data' => json_encode([
                    'LeaveSchedule' => [],
                    'ScheduleByDate' => [],
                    'ScheduleRoutine' => [
                        [
                            'ParamedicCode' => 'DR-001', 'ParamedicName' => 'dr. Uji Satu', 'DayNumber' => 1, 'ServiceUnitCode' => 'PL-01 ',
                            'ListTimeSchedule' => [['StartTime' => '08:00', 'EndTime' => '10:00'], ['StartTime' => '16:00', 'EndTime' => '18:00', 'Session' => 3]],
                        ],
                        [
                            'ParamedicCode' => 'DR-002', 'ParamedicName' => 'dr. Uji Dua', 'DayNumber' => 7, 'ServiceUnitCode' => 'PL-02',
                            'OperationalTimeName' => '08:00 - 10:00 | 16:00 - 18:00',
                        ],
                    ],
                ])], 200);
            }

            return Http::response(['data' => []], 200);
        });

        Cache::put(RegOnlinePoliReferenceService::CACHE_KEY, ['PL-01', 'PL-02'], 300);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function validSelections(): array
    {
        return [
            'hari ini, sesi pertama tanpa nomor sesi' => [['tgl' => '2026-12-28', 'sesi' => '1']],
            'pekan depan, nomor sesi dari SIMRS' => [['tgl' => '2027-01-04', 'sesi' => '3']],
            'hari Minggu, jam dalam bentuk teks' => [['tgl' => '2027-01-03', 'kodedokter' => 'DR-002', 'kodepoli' => 'PL-02', 'sesi' => '2']],
        ];
    }

    /**
     * @param  array<string, mixed>  $selection
     */
    #[DataProvider('validSelections')]
    public function test_schedule_offered_on_the_doctor_page_is_forwarded_to_regonline(array $selection): void
    {
        $this->warmUpSchedules();
        $booking = $this->booking($selection);

        $payload = $this->decryptPayload($this->post('/dokter/booking/dispatch', $booking));

        $this->assertSame(
            ['tgl' => $booking['tgl'], 'kodepoli' => $booking['kodepoli'], 'kodedokter' => $booking['kodedokter'], 'sesi' => (int) $booking['sesi']],
            array_diff_key($payload, ['exp' => true])
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function rejectedSelections(): array
    {
        return [
            'tanggal tidak ada di kalender' => [['tgl' => '2026-99-99'], 'tgl'],
            'tanggal lampau' => [['tgl' => '2026-12-21'], 'tgl'],
            'tanggal terlalu jauh' => [['tgl' => '2027-02-01'], 'tgl'],
            'sesi di luar batas RegOnline' => [['sesi' => '4'], 'sesi'],
            'dokter tidak ada' => [['kodedokter' => 'DR-999'], 'jadwal'],
            'dokter tidak praktik di hari itu' => [['tgl' => '2026-12-29'], 'jadwal'],
            'dokter tidak praktik di poli itu' => [['kodepoli' => 'PL-02'], 'jadwal'],
            'sesi tidak ada di jadwal' => [['sesi' => '2'], 'jadwal'],
        ];
    }

    /**
     * @param  array<string, mixed>  $selection
     */
    #[DataProvider('rejectedSelections')]
    public function test_booking_outside_the_real_schedule_is_never_signed(array $selection, string $errorKey): void
    {
        $this->warmUpSchedules();

        $this->post('/dokter/booking/dispatch', $this->booking($selection))
            ->assertRedirect(route('dokter.index'))
            ->assertSessionHasErrors([$errorKey]);
    }

    public function test_booking_is_rejected_when_the_clinic_is_inactive_in_regonline(): void
    {
        $this->warmUpSchedules();
        Cache::put(RegOnlinePoliReferenceService::CACHE_KEY, ['PL-02'], 300);

        $this->post('/dokter/booking/dispatch', $this->booking())->assertSessionHasErrors(['jadwal']);
    }

    public function test_booking_still_works_while_the_schedule_list_is_unavailable(): void
    {
        $payload = $this->decryptPayload($this->post('/dokter/booking/dispatch', $this->booking()));

        $this->assertSame('DR-001', $payload['kodedokter']);
    }

    public function test_prefilled_patient_data_is_validated_before_it_is_signed(): void
    {
        $this->warmUpSchedules();
        $patient = ['use_prefill' => '1', 'rm' => '00-12-34-56', 'dob' => '1990-05-17', 'wa' => '08123456789', 'cb' => 'PERSONAL'];

        foreach (['1990-02-31', '2027-01-01', '17/05/1990'] as $invalidBirthDate) {
            $this->post('/dokter/booking/dispatch', $this->booking([...$patient, 'dob' => $invalidBirthDate]))
                ->assertRedirect(route('dokter.index'))
                ->assertSessionHasErrors(['dob']);
        }

        $payload = $this->decryptPayload($this->post('/dokter/booking/dispatch', $this->booking($patient)));
        $this->assertSame(
            ['rm' => '00-12-34-56', 'dob' => '1990-05-17', 'wa' => '08123456789', 'cb' => 'PERSONAL'],
            array_intersect_key($payload, ['rm' => true, 'dob' => true, 'wa' => true, 'cb' => true])
        );
    }

    public function test_patient_sees_why_the_booking_was_rejected(): void
    {
        $this->warmUpSchedules();

        $this->followingRedirects()
            ->post('/dokter/booking/dispatch', $this->booking(['kodedokter' => 'DR-999']))
            ->assertOk()
            ->assertSee('id="bookingErrorAlert"', false)
            ->assertSee('Jadwal yang Anda pilih tidak tersedia lagi. Silakan pilih jadwal lain dari daftar dokter.');
    }

    private function warmUpSchedules(): void
    {
        $this->assertSame(2, $this->app->make(DoctorApiService::class)->fetchAndCacheAllDokter());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function booking(array $overrides = []): array
    {
        return [...['tgl' => '2026-12-28', 'kodepoli' => 'PL-01', 'kodedokter' => 'DR-001', 'sesi' => '1'], ...$overrides];
    }

    /**
     * @return array<string, mixed>
     */
    private function decryptPayload(TestResponse $response): array
    {
        $response->assertRedirectContains('https://regonline.example.test/?d=');
        $token = explode('?d=', (string) $response->headers->get('Location'))[1];
        $combined = (string) base64_decode(strtr($token, '-_', '+/'), true);
        $plaintext = openssl_decrypt(
            substr($combined, 28), 'aes-256-gcm', hash('sha256', self::SECRET, true), OPENSSL_RAW_DATA, substr($combined, 0, 12), substr($combined, 12, 16)
        );

        return json_decode((string) $plaintext, true, 512, JSON_THROW_ON_ERROR);
    }
}
