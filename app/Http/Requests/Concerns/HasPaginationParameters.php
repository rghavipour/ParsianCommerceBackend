<?php

namespace App\Http\Requests\Concerns;

use App\Support\Query\PaginationParams;
use Illuminate\Validation\Rule;

trait HasPaginationParameters
{
    /**
     * Return standard pagination & sorting validation rules (`page`, `per_page`, `sort`).
     *
     * @param  list<string>  $allowedSortFields
     * @return array<string, list<mixed>>
     */
    protected function paginationRules(array $allowedSortFields = ['id', 'created_at']): array
    {
        $maxPerPage = (int) config('parsian.pagination.max_per_page', 100);
        $allowedSortValues = [];

        foreach ($allowedSortFields as $field) {
            $allowedSortValues[] = $field;
            $allowedSortValues[] = '-'.$field;
        }

        return [
            /** Page number (starts at 1) */
            'page' => ['sometimes', 'integer', 'min:1'],
            /** Number of items per page (max 100) */
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.$maxPerPage],
            /** Sort field (prefix with '-' for descending order, e.g. -created_at) */
            'sort' => ['sometimes', 'string', Rule::in($allowedSortValues)],
        ];
    }

    /**
     * Build a typed PaginationParams DTO from validated query parameters.
     */
    public function paginationParams(string $defaultSort = '-created_at'): PaginationParams
    {
        $defaultPerPage = (int) config('parsian.pagination.default_per_page', 15);
        $maxPerPage = (int) config('parsian.pagination.max_per_page', 100);

        $perPage = (int) $this->validated('per_page', $defaultPerPage);
        $perPage = max(1, min($perPage, $maxPerPage));

        $rawSort = (string) $this->validated('sort', $defaultSort);
        $sortDir = str_starts_with($rawSort, '-') ? 'desc' : 'asc';
        $sortBy = ltrim($rawSort, '-');

        return new PaginationParams(
            page: max(1, (int) $this->validated('page', 1)),
            perPage: $perPage,
            sortBy: $sortBy,
            sortDir: $sortDir,
        );
    }
}
