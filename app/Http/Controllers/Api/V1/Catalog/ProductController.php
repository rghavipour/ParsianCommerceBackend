<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\ListProductsRequest;
use App\Http\Resources\Api\V1\Catalog\ProductDetailResource;
use App\Http\Resources\Api\V1\Catalog\ProductListResource;
use App\Services\Catalog\ProductCatalogService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Public Catalog', weight: 3)]
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService,
    ) {}

    /**
     * Search and paginate active catalog products (without prices).
     */
    #[Response(200, type: 'array{data: ProductListResource[], meta: array{request_id: string, current_page: int, last_page: int, per_page: int, total: int}}')]
    public function index(ListProductsRequest $request): JsonResponse
    {
        $paginator = $this->catalogService->paginate(
            pagination: $request->paginationParams(),
            filters: $request->filters(),
        );

        return $this->paginatedResponse($paginator, ProductListResource::class);
    }

    /**
     * Get active product details, technical specs, media, and allowed units by slug (without prices).
     */
    #[Response(200, type: 'array{data: ProductDetailResource, meta: array{request_id: string}}')]
    public function show(string $slug): JsonResponse
    {
        $record = $this->catalogService->findActiveBySlugOrFail($slug);

        return $this->successResponse(new ProductDetailResource($record));
    }
}
