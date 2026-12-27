<?php

namespace App\Http\Controllers;

use App\DTOs\Cms\FacilityServiceDto;
use App\Services\CmsApiService;

class FacilityController extends Controller
{
    public function __construct(
        protected CmsApiService $cmsApiService
    ) {}

    public function index()
    {
        $rawFacilities = $this->cmsApiService->getFacilities();
        $facilities = collect($rawFacilities)->map(fn ($item) => FacilityServiceDto::fromArray($item))->values();

        return view('facilities-and-services.index', compact('facilities'));
    }
}
