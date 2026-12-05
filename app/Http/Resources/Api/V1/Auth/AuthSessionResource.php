<?php

namespace App\Http\Resources\Api\V1\Auth;

use App\Data\Auth\AuthSessionData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuthSessionData
 */
class AuthSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->token,
            'token_type' => $this->tokenType,
            'is_new' => $this->isNew,
            'cart_merged' => $this->cartMerged,
            'user' => new UserResource($this->user),
        ];
    }
}
