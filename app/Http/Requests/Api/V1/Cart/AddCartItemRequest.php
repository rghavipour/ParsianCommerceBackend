<?php

namespace App\Http\Requests\Api\V1\Cart;

use App\Models\Cart;
use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum') === null
            || $this->user('sanctum')->can('interact', Cart::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Product ID */
            'product_id' => ['required', 'integer', 'min:1'],
            /** Allowed measurement unit ID for the product */
            'unit_id' => ['required', 'integer', 'min:1'],
            /** Requested quantity (must be greater than zero) */
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            /** Optional line-item note for sales review */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
