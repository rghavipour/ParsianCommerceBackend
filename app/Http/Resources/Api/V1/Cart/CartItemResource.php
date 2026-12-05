<?php

namespace App\Http\Resources\Api\V1\Cart;

use App\Http\Resources\Api\V1\Catalog\UnitResource;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasProduct = $this->relationLoaded('product') && $this->product !== null;
        $isActive = $hasProduct ? (bool) $this->product->is_active : false;

        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'unit_id' => (int) $this->unit_id,
            'quantity' => number_format((float) $this->quantity, 2, '.', ''),
            'note' => $this->note,
            'is_product_active' => $isActive,
            'warning' => $hasProduct && ! $isActive ? (string) __('messages.cart_item_inactive_warning') : null,
            'product' => $hasProduct ? [
                'id' => (int) $this->product->id,
                'code' => $this->product->code,
                'name' => (string) $this->product->name,
                'slug' => (string) $this->product->slug,
                'is_active' => $isActive,
            ] : null,
            'unit' => new UnitResource($this->whenLoaded('unit')),
        ];
    }
}
