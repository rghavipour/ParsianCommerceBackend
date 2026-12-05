<?php

namespace App\Http\Resources\Api\V1\Cart;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->whenLoaded('items');

        return [
            'id' => (int) $this->id,
            'cart_token' => $this->session_token,
            'items_count' => $this->relationLoaded('items') ? $this->items->count() : 0,
            'items' => CartItemResource::collection($items),
        ];
    }

    /**
     * @return array{id: null, cart_token: ?string, items_count: int, items: list<mixed>}
     */
    public static function emptyPayload(?string $cartToken = null): array
    {
        return [
            'id' => null,
            'cart_token' => $cartToken,
            'items_count' => 0,
            'items' => [],
        ];
    }
}
