<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Concerns\HasPaginationParameters;
use Illuminate\Foundation\Http\FormRequest;

abstract class PaginatedQueryRequest extends FormRequest
{
    use HasPaginationParameters;

    /**
     * Allowed column names for sorting this endpoint.
     *
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['id', 'created_at'];
    }

    /**
     * Base validation rules merged with endpoint-specific filter rules.
     *
     * @return array<string, list<mixed>>
     */
    protected function filterRules(): array
    {
        return [];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge(
            $this->paginationRules($this->allowedSortFields()),
            $this->filterRules(),
        );
    }
}
