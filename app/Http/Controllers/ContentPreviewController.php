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
            'site_themes' => $this->renderSiteThemePreview($data, $previewMeta),
        };

        return $this->withNoStoreHeaders($response);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $previewMeta
     */
    private function renderSiteThemePreview(array $data, array $previewMeta): Response
    {
        $previewTheme = SiteThemeDto::fromCmsArray($data, isPreview: true);
        $this->siteThemeService->overrideForPreview($previewTheme);
        View::share('activeSiteTheme', $previewTheme);

        return response()->view('home.index', array_merge(
            $this->homeController->buildHomeViewData(),
            [
                'activeSiteTheme' => $previewTheme,
                'previewMeta' => $previewMeta,
                'noindex' => true,
            ]
        ));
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
