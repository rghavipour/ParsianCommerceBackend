<?php

namespace App\Http\Concerns;

use App\Enums\ErrorCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

trait ApiResponse
{
    /**
     * Return a standardized success JSON response (`data` + `meta.request_id`).
     *
     * @param  array<string, mixed>  $extraMeta
     */
    protected function successResponse(
        mixed $data = null,
        int $status = 200,
        array $extraMeta = [],
    ): JsonResponse {
        return response()->json([
            'data' => $data,
            'meta' => array_merge([
                'request_id' => $this->resolveRequestId(),
            ], $extraMeta),
        ], $status, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Return a standardized 201 Created JSON response.
     */
    protected function createdResponse(mixed $data = null): JsonResponse
    {
        return $this->successResponse($data, 201);
    }

    /**
     * Return a standardized 202 Accepted JSON response.
     */
    protected function acceptedResponse(mixed $data = null): JsonResponse
    {
        return $this->successResponse($data, 202);
    }

    /**
     * Return a standardized paginated list response matching Api-spec.md §2.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @param  class-string<JsonResource>|null  $resourceClass
     */
    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        ?string $resourceClass = null,
        int $status = 200,
    ): JsonResponse {
        $items = $resourceClass !== null
            ? $resourceClass::collection($paginator->items())->resolve(request())
            : $paginator->items();

        return $this->successResponse(
            data: $items,
            status: $status,
            extraMeta: [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    /**
     * Return a standardized error JSON response matching Api-spec.md §2.
     *
     * @param  array<string, list<string>>  $fields
     * @param  array<string, string>  $headers
     */
    protected function errorResponse(
        ErrorCode $errorCode,
        ?string $message = null,
        ?int $status = null,
        array $fields = [],
        array $headers = [],
    ): JsonResponse {
        $error = [
            'code' => $errorCode->value,
            'message' => $message ?? $errorCode->defaultMessage(),
        ];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json([
            'error' => $error,
        ], $status ?? $errorCode->httpStatus(), $headers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function resolveRequestId(): string
    {
        $requestId = request()?->attributes->get('request_id');

        if (is_string($requestId) && $requestId !== '') {
            return $requestId;
        }

        return (string) Str::ulid();
    }
}
