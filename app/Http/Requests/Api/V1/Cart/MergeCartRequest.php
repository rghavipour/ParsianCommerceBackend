<?php

namespace App\Http\Requests\Api\V1\Cart;

use App\Models\Cart;
use Illuminate\Foundation\Http\FormRequest;

class MergeCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('merge', Cart::class);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('cart_token') && $this->headers->has('X-Cart-Token')) {
            $this->merge([
                'cart_token' => $this->header('X-Cart-Token'),
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Guest cart session token (optional if sent via X-Cart-Token header) */
            'cart_token' => ['required', 'string', 'max:100'],
        ];
    }
}
