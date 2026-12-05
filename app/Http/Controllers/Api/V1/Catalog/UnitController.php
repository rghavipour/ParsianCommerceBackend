<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Catalog\UnitResource;
use App\Services\Catalog\UnitService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Public Catalog', weight: 3)]
class UnitController extends Controller
{
    public function __construct(
        private readonly UnitService $unitService,
    ) {}

    /**
     * List all active measurement units.
     */
    #[Response(200, type: 'array{data: UnitResource[], meta: array{request_id: string}}')]
    public function index(): JsonResponse
    {
        $units = $this->unitService->getActiveUnits();

        return $this->successResponse(UnitResource::collection($units));
    }
}
