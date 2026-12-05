<?php

namespace App\Http\Requests\Api\V1\Cart;

use App\Models\Cart;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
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
            /** Updated requested quantity (must be greater than zero) */
            'quantity' => ['sometimes', 'numeric', 'gt:0', 'max:999999'],
            /** Optional line-item note */
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
