<?php

namespace App\Http\Resources\Api\V1\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'mobile' => $this->mobile,
            'name' => $this->name,
            'email' => $this->email,
            'national_code' => $this->national_code,
            'company_name' => $this->company_name,
            'role' => $this->role?->value ?? 'customer',
            'is_active' => (bool) $this->is_active,
            'addresses' => AddressResource::collection($this->whenLoaded('addresses')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
