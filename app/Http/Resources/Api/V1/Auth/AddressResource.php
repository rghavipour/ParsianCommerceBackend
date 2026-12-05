<?php

namespace App\Http\Resources\Api\V1\Auth;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Address
 */
class AddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'province' => (string) $this->province,
            'city' => (string) $this->city,
            'postal_code' => $this->postal_code,
            'address_line' => (string) $this->address_line,
            'receiver_name' => (string) $this->receiver_name,
            'receiver_mobile' => (string) $this->receiver_mobile,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
