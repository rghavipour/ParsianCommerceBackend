<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\ErrorCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_me_endpoints(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', ErrorCode::Unauthenticated->value);
    }

    public function test_authenticated_user_can_view_and_patch_name_with_persian_normalization(): void
    {
        $user = User::factory()->create([
            'mobile' => '09121234567',
            'name' => 'نام اولیه',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.mobile', '09121234567')
            ->assertJsonPath('data.name', 'نام اولیه')
            ->assertJsonStructure(['data' => ['id', 'mobile', 'name', 'role', 'is_active'], 'meta' => ['request_id']]);

        $this->patchJson('/api/v1/me', [
            'name' => 'علي اكبري',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'علی اکبری');

        $this->patchJson('/api/v1/me', [
            'name' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationError->value)
            ->assertJsonStructure(['error' => ['fields' => ['name']]]);
    }
}
