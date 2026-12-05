<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Enums\CategorySegment;
use App\Http\Requests\Api\V1\PaginatedQueryRequest;
use Illuminate\Validation\Rule;

class ListProductsRequest extends PaginatedQueryRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('include_children')) {
            $parsed = filter_var($this->input('include_children'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($parsed !== null) {
                $this->merge(['include_children' => $parsed]);
            }
        }
    }

    /**
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['id', 'name', 'code', 'created_at'];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function filterRules(): array
    {
        return [
            /** Filter by category slug */
            'category' => ['sometimes', 'nullable', 'string', 'max:150'],
            /** Include products from child subcategories (defaults to true) */
            'include_children' => ['sometimes', 'boolean'],
            /** Search query matching product name or technical code (auto-normalized) */
            'q' => ['sometimes', 'nullable', 'string', 'max:150'],
            /** Filter by market segment (industrial or automotive) */
            'segment' => ['sometimes', 'nullable', 'string', Rule::enum(CategorySegment::class)],
            /** Dynamic technical specification JSONB filters (e.g. spec[grade]=8.8) */
            'spec' => ['sometimes', 'array'],
            'spec.*' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array{
     *   q: ?string,
     *   category: ?string,
     *   include_children: bool,
     *   segment: ?CategorySegment,
     *   spec: array<string, string>
     * }
     */
    public function filters(): array
    {
        $rawSegment = $this->validated('segment');

        /** @var array<string, string> $spec */
        $spec = $this->validated('spec', []);

        return [
            'q' => $this->validated('q'),
            'category' => $this->validated('category'),
            'include_children' => (bool) $this->validated('include_children', true),
            'segment' => is_string($rawSegment) ? CategorySegment::tryFrom($rawSegment) : null,
            'spec' => $spec,
        ];
    }
}
