<?php

namespace App\Http\Controllers\Api\V1\Cart\Concerns;

use Illuminate\Http\Request;

trait ResolvesCartToken
{
    protected function resolveCartToken(Request $request): ?string
    {
        $token = $request->header('X-Cart-Token') ?? $request->input('cart_token');

        if (! is_string($token)) {
            return null;
        }

        $trimmed = trim($token);

        return $trimmed === '' ? null : $trimmed;
    }
}
