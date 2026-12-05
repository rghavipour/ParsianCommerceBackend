<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Enums\CategorySegment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Filter by market segment (industrial or automotive) */
            'segment' => ['sometimes', 'nullable', 'string', Rule::enum(CategorySegment::class)],
        ];
    }

    public function resolvedSegment(): ?CategorySegment
    {
        $raw = $this->validated('segment');

        return is_string($raw) ? CategorySegment::tryFrom($raw) : null;
    }
}
