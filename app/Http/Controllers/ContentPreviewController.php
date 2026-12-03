<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Cms\ArticleDto;
use App\DTOs\Cms\FacilityServiceDto;
use App\DTOs\Cms\NewsDto;
use App\DTOs\Cms\PromotionDto;
use App\DTOs\Cms\RoomFacilityDto;
use App\DTOs\Cms\SiteThemeDto;
use App\Services\CmsApiService;
use App\Services\SiteThemeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as BladeView;

class ContentPreviewController extends Controller
{
    /**
     * @var list<string>
     */
    public const SUPPORTED_MODULES = [
        'news',
        'articles',
        'promotions',
        'facility_services',
        'room_facilities',
        'site_themes',
    ];

    /**
     * @var array<string, string>
     */
    public const SITE_THEME_PREVIEW_PAGES = [
        'home' => 'Beranda',
        'dokter' => 'Cari Dokter',
        'glosarium' => 'Kamus Medis',
        'ruang-perawatan' => 'Ruang Perawatan',
        'fasilitas' => 'Fasilitas & Layanan',
        'informasi-pelanggan' => 'Info Pelanggan',
    ];

    public function __construct(
        protected CmsApiService $cmsApiService,
        protected SiteThemeService $siteThemeService,
        protected HomeController $homeController
    ) {}

    public function show(Request $request): Response
    {
        $module = trim((string) $request->query('module', ''));
        $rawId = $request->query('id');
        $token = trim((string) $request->query('token', ''));
        $rawLang = (string) $request->query('lang', 'id');
        $locale = in_array($rawLang, ['id', 'en'], true) ? $rawLang : 'id';

        app()->setLocale($locale);

        if (! in_array($module, self::SUPPORTED_MODULES, true)) {
            return $this->errorResponse(404, __('Modul pratinjau tidak dikenali.'));
        }

        if (! is_numeric($rawId) || (int) $rawId <= 0 || $token === '') {
            return $this->errorResponse(403, __('Tautan pratinjau tidak valid atau sudah kedaluwarsa.'));
        }

        $result = $this->cmsApiService->getContentPreview($module, (int) $rawId, $token, $locale);

        if (! $result['ok'] || ! is_array($result['data'])) {
            return $this->errorResponse(
                $result['status'],
                $result['message'] ?? __('Layanan pratinjau belum tersedia saat ini. Silakan coba beberapa saat lagi.')
            );
        }

        $data = $result['data'];
        $previewMeta = [
            'is_preview' => true,
            'module' => $module,
            'publication_state' => (string) ($result['meta']['publication_state'] ?? 'draft'),
            'locale' => $locale,
        ];

        $response = match ($module) {
            'news' => response()->view('news.show', [
                'news' => NewsDto::fromArray($data),
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]),
            'articles' => response()->view('articles.show', [
                'article' => ArticleDto::fromArray($data),
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]),
            'room_facilities' => response()->view('ruang-perawatan.show', [
                'room' => RoomFacilityDto::fromArray($data),
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]),
            'promotions' => response()->view('preview.show', [
                'module' => 'promotions',
                'promotion' => PromotionDto::fromArray($data),
                'facility' => null,
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]),
            'facility_services' => response()->view('preview.show', [
                'module' => 'facility_services',
                'promotion' => null,
                'facility' => FacilityServiceDto::fromArray($data),
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]),
            'site_themes' => $this->renderSiteThemePreview($request, $data, $previewMeta, (int) $rawId, $token, $locale),
        };

        return $this->withNoStoreHeaders($response);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $previewMeta
     */
    private function renderSiteThemePreview(
        Request $request,
        array $data,
        array $previewMeta,
        int $id,
        string $token,
        string $locale
    ): Response {
        $previewTheme = SiteThemeDto::fromCmsArray($data, isPreview: true);
        $this->siteThemeService->overrideForPreview($previewTheme);
        View::share('activeSiteTheme', $previewTheme);

        $requestedPage = strtolower(trim((string) $request->query('page', 'home')));
        $activePage = array_key_exists($requestedPage, self::SITE_THEME_PREVIEW_PAGES)
            ? $requestedPage
            : 'home';

        $pageSwitcher = [];
        foreach (self::SITE_THEME_PREVIEW_PAGES as $pageKey => $labelKey) {
            $pageSwitcher[] = [
                'key' => $pageKey,
                'label' => __($labelKey),
                'url' => route('content.preview', [
                    'module' => 'site_themes',
                    'id' => $id,
                    'token' => $token,
                    'lang' => $locale,
                    'page' => $pageKey,
                ]),
                'active' => $pageKey === $activePage,
            ];
        }

        $previewMeta['active_page'] = $activePage;
        $previewMeta['page_switcher'] = $pageSwitcher;

        [$viewName, $viewData] = $this->resolveSiteThemePreviewView($activePage);

        return response()->view($viewName, array_merge(
            $viewData,
            [
                'activeSiteTheme' => $previewTheme,
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]
        ));
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function resolveSiteThemePreviewView(string $page): array
    {
        if ($page === 'home') {
            return ['home.index', $this->homeController->buildHomeViewData()];
        }

        if ($page === 'informasi-pelanggan') {
            return ['customer-information.index', []];
        }

        $controllerView = match ($page) {
            'dokter' => app(DokterController::class)->spesialisasi(),
            'glosarium' => app(GlossaryController::class)->index(Request::create('/glosarium', 'GET')),
            'ruang-perawatan' => app(RoomController::class)->index(),
            'fasilitas' => app(FacilityController::class)->index(),
            default => null,
        };

        if ($controllerView instanceof BladeView) {
            return [$controllerView->name(), $controllerView->getData()];
        }

        return ['home.index', $this->homeController->buildHomeViewData()];
    }

    private function errorResponse(int $status, string $message): Response
    {
        $title = match ($status) {
            403 => __('Tautan Pratinjau Tidak Valid atau Kedaluwarsa'),
            404 => __('Konten Pratinjau Tidak Ditemukan'),
            default => __('Pratinjau Sementara Tidak Tersedia'),
        };

        $response = response()->view('preview.error', [
            'statusCode' => $status,
            'errorTitle' => $title,
            'errorMessage' => $message,
            'noindex' => true,
        ], $status);

        return $this->withNoStoreHeaders($response);
    }

    private function withNoStoreHeaders(Response $response): Response
    {
        return $response
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
