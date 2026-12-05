<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_messages_and_validation_switch_between_persian_and_english_via_accept_language(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['mobile' => 'bad-fa'])
            ->assertUnprocessable()
            ->assertJsonPath('error.message', 'اطلاعات ارسالی معتبر نمی‌باشد.')
            ->assertJsonPath('error.fields.mobile.0', 'فرمت شماره همراه معتبر نیست (مثال: 09123456789).');

        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/otp/request', ['mobile' => 'bad-en'])
            ->assertUnprocessable()
            ->assertJsonPath('error.message', 'The submitted data is invalid.')
            ->assertJsonPath('error.fields.mobile.0', 'The mobile number format is invalid (e.g. 09123456789).');

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.message', 'Authentication is required or the provided token is invalid.');

        $this->withHeader('Accept-Language', 'fa-IR')
            ->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.message', 'احراز هویت الزامی است یا توکن نامعتبر است.');

        app()->setLocale('fa');
        $this->assertSame('مدیر سیستم', UserRole::Admin->label());

        app()->setLocale('en');
        $this->assertSame('Administrator', UserRole::Admin->label());
    }
}
