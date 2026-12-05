<?php

namespace App\Http\Resources\Api\V1\Catalog;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Unit
 */
class ProductUnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'symbol' => $this->symbol,
            'is_default' => (bool) ($this->pivot->is_default ?? false),
            'conversion_rate' => (float) ($this->pivot->conversion_rate ?? 1.0),
        ];
    }
}
