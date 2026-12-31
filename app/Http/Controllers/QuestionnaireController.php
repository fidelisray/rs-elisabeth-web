<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionnaireRequest;
use App\Http\Requests\SubmitDynamicFormWebRequest;
use App\Services\QuestionnaireService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QuestionnaireController extends Controller
{
    protected QuestionnaireService $questionnaireService;

    public function __construct(QuestionnaireService $questionnaireService)
    {
        $this->questionnaireService = $questionnaireService;
    }

    /**
     * Skala standar penilaian kuesioner.
     */
    protected function getScales(): array
    {
        return [
            'puas' => [
                'Sangat Tidak Puas',
                'Tidak Puas',
                'Puas',
                'Sangat Puas',
            ],
            'setuju' => [
                'Sangat Tidak Setuju',
                'Tidak Setuju',
                'Setuju',
                'Sangat Setuju',
            ],
            'mudah' => [
                'Sangat Tidak Mudah',
                'Tidak Mudah',
                'Mudah',
                'Sangat Mudah',
            ],
            'memadai' => [
                'Sangat Tidak Memadai',
                'Tidak Memadai',
                'Memadai',
                'Sangat Memadai',
            ],
        ];
    }

    /**
     * Opsi profil demografi responden.
     */
    protected function getDemographicOptions(): array
    {
        return [
            'age_groups' => ['< 15 tahun', '15 - 64 tahun', '> 64 tahun'],
            'genders' => ['Laki-laki', 'Perempuan'],
            'payments' => ['Tunai', 'BPJS Kesehatan', 'Asuransi', 'Jaminan Perusahaan'],
        ];
    }

    /**
     * Portal Hub Kuesioner Kepuasan Pasien.
     */
    public function index(): View
    {
        $units = [
            [
                'slug' => 'igd',
                'route' => route('questionnaire.igd'),
                'title' => 'Instalasi Gawat Darurat (IGD)',
                'description' => 'Penilaian layanan kegawatdaruratan, kecepatan triase, responsivitas dokter/perawat, dan fasilitas ruang tunggu IGD.',
                'icon' => 'fa-solid fa-truck-medical',
                'questions_count' => 19,
                'time_estimate' => '3-4 menit',
                'color' => '#e11d48', // Medical Rose
            ],
            [
                'slug' => 'rawat-jalan',
                'route' => route('questionnaire.rawat-jalan'),
                'title' => 'Poliklinik Rawat Jalan',
                'description' => 'Penilaian kenyamanan ruang tunggu, ketepatan jadwal dokter, keramahan staf pendaftaran/apotek/kasir, dan fasilitas poliklinik.',
                'icon' => 'fa-solid fa-stethoscope',
                'questions_count' => 15,
                'time_estimate' => '2-3 menit',
                'color' => '#008fd7', // Medical Blue
            ],
            [
                'slug' => 'rawat-inap',
                'route' => route('questionnaire.rawat-inap'),
                'title' => 'Ruang Rawat Inap',
                'description' => 'Penilaian kenyamanan kamar & tempat tidur, kebersihan, frekuensi visite dokter, asuhan keperawatan, dan mutu makanan diet.',
                'icon' => 'fa-solid fa-bed-pulse',
                'questions_count' => 23,
                'time_estimate' => '4-5 menit',
                'color' => '#059669', // Healing Emerald
            ],
        ];

        return view('questionnaire.index', compact('units'));
    }

    /**
     * Deteksi kanal pengisian survei dari parameter query URL.
     */
    protected function resolveSubmissionSource(Request $request): string
    {
        return $request->query('source') === 'qr_barcode' ? 'qr_barcode' : 'web_public';
    }

    /**
     * Halaman Kuesioner Kepuasan Pasien IGD.
     */
    public function igd(Request $request): View|Response
    {
        if ($delegated = $this->renderLegacyFormIfConfigured($request, 'igd', route('questionnaire.igd.store'), 'Instalasi Gawat Darurat')) {
            return $delegated;
        }

        return $this->renderUnitQuestionnaire(
            request: $request,
            type: 'igd',
            title: 'Kuesioner Kepuasan Pasien IGD',
            badge: 'Instalasi Gawat Darurat',
            badgeIcon: 'fa-solid fa-truck-medical',
            actionRoute: route('questionnaire.igd.store'),
        );
    }

    /**
     * Memproses submit kuesioner IGD.
     */
    public function storeIgd(Request $request): JsonResponse|RedirectResponse
    {
        return $this->handleStoreOrDelegate('igd', $request);
    }

    /**
     * Halaman Kuesioner Kepuasan Pasien Rawat Jalan.
     */
    public function rawatJalan(Request $request): View|Response
    {
        if ($delegated = $this->renderLegacyFormIfConfigured($request, 'rawat-jalan', route('questionnaire.rawat-jalan.store'), 'Poliklinik Rawat Jalan')) {
            return $delegated;
        }

        return $this->renderUnitQuestionnaire(
            request: $request,
            type: 'rawat-jalan',
            title: 'Kuesioner Kepuasan Pasien Rawat Jalan',
            badge: 'Poliklinik Rawat Jalan',
            badgeIcon: 'fa-solid fa-stethoscope',
            actionRoute: route('questionnaire.rawat-jalan.store'),
        );
    }

    /**
     * Memproses submit kuesioner Rawat Jalan.
     */
    public function storeRawatJalan(Request $request): JsonResponse|RedirectResponse
    {
        return $this->handleStoreOrDelegate('rawat-jalan', $request);
    }

    /**
     * Halaman Kuesioner Kepuasan Pasien Rawat Inap.
     */
    public function rawatInap(Request $request): View|Response
    {
        if ($delegated = $this->renderLegacyFormIfConfigured($request, 'rawat-inap', route('questionnaire.rawat-inap.store'), 'Ruang Rawat Inap')) {
            return $delegated;
        }

        return $this->renderUnitQuestionnaire(
            request: $request,
            type: 'rawat-inap',
            title: 'Kuesioner Kepuasan Pasien Rawat Inap',
            badge: 'Ruang Rawat Inap',
            badgeIcon: 'fa-solid fa-bed-pulse',
            actionRoute: route('questionnaire.rawat-inap.store'),
        );
    }

    /**
     * Memproses submit kuesioner Rawat Inap.
     */
    public function storeRawatInap(Request $request): JsonResponse|RedirectResponse
    {
        return $this->handleStoreOrDelegate('rawat-inap', $request);
    }

    protected function renderUnitQuestionnaire(
        Request $request,
        string $type,
        string $title,
        string $badge,
        string $badgeIcon,
        string $actionRoute,
    ): View {
        $unitSchema = $this->questionnaireService->resolveUnitSchema($type);
        $questions = $unitSchema['questions'];
        $scales = $unitSchema['scales'];
        $demographics = $unitSchema['demographics'];
        $suggestionPrompt = $unitSchema['suggestion_prompt'];
        $isSuggestionRequired = $unitSchema['is_suggestion_required'];
        $submissionSource = $this->resolveSubmissionSource($request);

        return view('questionnaire.show', compact(
            'type',
            'title',
            'badge',
            'badgeIcon',
            'actionRoute',
            'questions',
            'suggestionPrompt',
            'isSuggestionRequired',
            'demographics',
            'scales',
            'submissionSource',
        ));
    }

    protected function renderLegacyFormIfConfigured(Request $request, string $type, string $submitUrl, string $badge): ?Response
    {
        $legacyToken = config("cms_api.legacy_form_slugs.{$type}");
        if (! is_string($legacyToken) || trim($legacyToken) === '') {
            return null;
        }

        $token = trim($legacyToken);

        return app(DynamicFormController::class)->renderToken(
            request: $request,
            token: $token,
            source: 'qr_barcode',
            submitUrl: $submitUrl,
            uploadUrl: route('dynamic-forms.upload', ['token' => $token]),
            breadcrumbs: [
                ['label' => __('Beranda'), 'url' => url('/')],
                ['label' => __('Kuesioner'), 'url' => route('questionnaire.index')],
                ['label' => __($badge)],
            ]
        );
    }

    protected function handleStoreOrDelegate(string $type, Request $request): JsonResponse|RedirectResponse
    {
        $legacyToken = config("cms_api.legacy_form_slugs.{$type}");
        if (is_string($legacyToken) && trim($legacyToken) !== '') {
            $dynamicRequest = app(SubmitDynamicFormWebRequest::class);

            return app(DynamicFormController::class)->submitToken(
                $dynamicRequest,
                trim($legacyToken),
                forcedSource: 'qr_barcode'
            );
        }

        $storeRequest = app(StoreQuestionnaireRequest::class);

        return $this->handleStore($type, $storeRequest);
    }

    /**
     * Eksekutor pemrosesan submit ke QuestionnaireService.
     */
    protected function handleStore(string $type, StoreQuestionnaireRequest $request): JsonResponse|RedirectResponse
    {
        $validatedData = $request->validated();
        $result = $this->questionnaireService->sendQuestionnaire($type, $validatedData, $request->questionCodes());

        if ($request->expectsJson() || $request->ajax()) {
            if ($result['success'] ?? false) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                ]);
            }

            $status = match ($result['http_code'] ?? 503) {
                422 => 422, 429 => 429, default => 503
            };
            $headers = isset($result['retry_after']) ? ['Retry-After' => (string) $result['retry_after']] : [];

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? __('Gagal memproses kuesioner Anda.'),
                'errors' => $result['errors'] ?? [],
            ], $status, $headers);
        }

        if ($result['success'] ?? false) {
            return back()->with([
                'questionnaire_success' => true,
                'questionnaire_message' => $result['message'],
            ]);
        }

        return back()
            ->withInput()
            ->withErrors($result['errors'] ?? [])
            ->with('questionnaire_error', $result['message'] ?? __('Terjadi kesalahan saat memproses data Anda. Silakan coba lagi.'));
    }
}
