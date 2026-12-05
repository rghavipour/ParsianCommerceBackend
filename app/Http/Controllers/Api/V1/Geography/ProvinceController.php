<?php

namespace App\Http\Controllers\Api\V1\Geography;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Geography\CityResource;
use App\Http\Resources\Api\V1\Geography\ProvinceResource;
use App\Services\Geography\GeographyService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Geography', weight: 2)]
class ProvinceController extends Controller
{
    public function __construct(
        private readonly GeographyService $geographyService,
    ) {}

    /**
     * List all active provinces.
     */
    #[Response(200, type: 'array{data: ProvinceResource[], meta: array{request_id: string}}')]
    public function index(): JsonResponse
    {
        $provinces = $this->geographyService->getActiveProvinces();

        return $this->successResponse(ProvinceResource::collection($provinces));
    }

    /**
     * List active cities for a given active province.
     */
    #[Response(200, type: 'array{data: CityResource[], meta: array{request_id: string}}')]
    public function cities(int $province): JsonResponse
    {
        $cities = $this->geographyService->getActiveCitiesByProvince($province);

        return $this->successResponse(CityResource::collection($cities));
    }
}
