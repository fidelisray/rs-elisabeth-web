<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCrmLeadWebRequest;
use App\Services\CmsApiService;
use App\Support\CrmLeadFeature;
use Illuminate\Http\JsonResponse;

class CrmLeadController extends Controller
{
    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function store(StoreCrmLeadWebRequest $request): JsonResponse
    {
        if (! CrmLeadFeature::isEnabled()) {
            return $this->serviceUnavailableResponse();
        }

        $validated = $request->validated();
        $sourceType = (string) $validated['source_type'];

        if (! CrmLeadFeature::isSourceEnabled($sourceType)) {
            return $this->serviceUnavailableResponse();
        }
        $sourceId = ($sourceType === 'general' || ! isset($validated['source_id']))
            ? null
            : (int) $validated['source_id'];
        $leadTopicId = ($sourceType === 'general' && isset($validated['lead_topic_id']))
            ? (int) $validated['lead_topic_id']
            : null;

        $payload = [
            'full_name' => (string) $validated['full_name'],
            'phone_number' => (string) $validated['phone_number'],
            'email' => $validated['email'] ?? null,
            'message' => (string) $validated['message'],
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'lead_topic_id' => $leadTopicId,
            'utm_source' => $validated['utm_source'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'locale' => in_array(app()->getLocale(), ['id', 'en'], true) ? app()->getLocale() : 'id',
            'source_channel' => 'web_public',
            'submitted_at' => now()->toIso8601String(),
        ];

        $result = $this->cmsApiService->submitLead($payload);

        if (($result['status'] ?? '') === 'success' && is_string($result['lead_code'] ?? null)) {
            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? __('Permintaan informasi Anda berhasil dikirim. Tim kami akan segera menghubungi Anda.'),
                'data' => [
                    'lead_code' => $result['lead_code'],
                    'submitted_at' => $result['submitted_at'] ?? null,
                ],
            ], 201);
        }

        $status = match ($result['http_code'] ?? 503) {
            422 => 422,
            429 => 429,
            default => 503,
        };
        $headers = isset($result['retry_after']) ? ['Retry-After' => (string) $result['retry_after']] : [];

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? __('Layanan permintaan informasi belum tersedia. Silakan coba lagi nanti.'),
            'errors' => $result['errors'] ?? [],
        ], $status, $headers);
    }

    private function serviceUnavailableResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => __('Layanan permintaan informasi sedang tidak tersedia saat ini. Silakan hubungi kami melalui WhatsApp.'),
            'errors' => [],
        ], JsonResponse::HTTP_SERVICE_UNAVAILABLE);
    }
}
