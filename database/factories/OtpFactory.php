<?php

namespace Database\Factories;

use App\Models\Otp;
use App\Services\Auth\OtpService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Otp>
 */
class OtpFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mobile' => '09'.fake()->numerify('#########'),
            'code_hash' => OtpService::hashCode('123456'),
            'attempts' => 0,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'expires_at' => now()->addSeconds(120),
            'used_at' => null,
            'created_at' => now(),
        ];
    }

    public function withCode(string $code): static
    {
        return $this->state(fn (array $attributes): array => [
            'code_hash' => OtpService::hashCode($code),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function used(): static
    {
        return $this->state(fn (array $attributes): array => [
            'used_at' => now()->subSeconds(10),
        ]);
    }
}
