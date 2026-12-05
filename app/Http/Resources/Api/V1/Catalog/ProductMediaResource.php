<?php

namespace App\Http\Resources\Api\V1\Catalog;

use App\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StoredFile
 */
class ProductMediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => (string) $this->uuid,
            'url' => $this->publicUrl(),
            'original_name' => (string) $this->original_name,
            'mime' => (string) $this->mime,
            'size' => (int) $this->size,
        ];
    }
}
