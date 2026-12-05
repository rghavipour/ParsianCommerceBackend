<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\ListCategoriesRequest;
use App\Http\Resources\Api\V1\Catalog\CategoryResource;
use App\Services\Catalog\CategoryService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Public Catalog', weight: 3)]
class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    /**
     * Get the active hierarchical category tree (optionally filtered by segment).
     */
    #[Response(200, type: 'array{data: CategoryResource[], meta: array{request_id: string}}')]
    public function index(ListCategoriesRequest $request): JsonResponse
    {
        $categories = $this->categoryService->getTree($request->resolvedSegment());

        return $this->successResponse(CategoryResource::collection($categories));
    }

    /**
     * Get an active category and its active subcategories by slug.
     */
    #[Response(200, type: 'array{data: CategoryResource, meta: array{request_id: string}}')]
    public function show(string $slug): JsonResponse
    {
        $category = $this->categoryService->findActiveBySlugOrFail($slug);

        return $this->successResponse(new CategoryResource($category));
    }
}
