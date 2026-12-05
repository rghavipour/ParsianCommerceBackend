<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\ErrorCode;
use App\Enums\SmsStatus;
use App\Enums\UserRole;
use App\Jobs\Sms\SendSmsJob;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Otp;
use App\Models\Product;
use App\Models\SmsLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_request_normalizes_mobile_returns_202_masks_sms_log_and_encrypts_job(): void
    {
        Queue::fake();

        $oldOtp = Otp::factory()->create([
            'mobile' => '09123456789',
            'used_at' => null,
        ]);

        $response = $this->postJson('/api/v1/auth/otp/request', [
            'mobile' => '۰۹۱۲۳۴۵۶۷۸۹',
        ]);

        $response
            ->assertAccepted()
            ->assertHeader('X-Request-Id')
            ->assertJsonPath('data.expires_in', 120)
            ->assertJsonPath('data.resend_after', 60)
            ->assertJsonStructure(['data' => ['expires_in', 'resend_after'], 'meta' => ['request_id']]);

        $this->assertNotNull($oldOtp->fresh()->used_at);

        $latestOtp = Otp::query()->where('mobile', '09123456789')->latest('id')->first();
        $this->assertNotNull($latestOtp);
        $this->assertSame(0, $latestOtp->attempts);

        $smsLog = SmsLog::query()->where('mobile', '09123456789')->first();
        $this->assertNotNull($smsLog);
        $this->assertSame('otp', $smsLog->template_name);
        $this->assertSame(SmsStatus::Pending, $smsLog->status);
        $this->assertSame('***', $smsLog->params['code'] ?? null);

        Queue::assertPushed(SendSmsJob::class, function (SendSmsJob $job) use ($smsLog): bool {
            return $job instanceof ShouldBeEncrypted && $job->smsLogId === $smsLog->id;
        });
    }

    public function test_otp_request_enforces_validation_and_rate_limit_with_retry_after(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/auth/otp/request', ['mobile' => '12345'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationError->value)
            ->assertJsonStructure(['error' => ['code', 'message', 'fields' => ['mobile']]]);

        $mobile = '09129998877';
        RateLimiter::clear('otp-cooldown:'.$mobile);
        RateLimiter::clear('otp-mobile-hour:'.$mobile);

        $this->postJson('/api/v1/auth/otp/request', ['mobile' => $mobile])->assertAccepted();

        $this->postJson('/api/v1/auth/otp/request', ['mobile' => $mobile])
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('error.code', ErrorCode::RateLimited->value);
    }

    public function test_otp_verify_registers_new_customer_merges_x_cart_token_and_prevents_replay(): void
    {
        $product = Product::factory()->create();
        $unit = Unit::factory()->create();
        $product->units()->attach($unit->id, ['is_default' => true, 'conversion_rate' => 1]);

        $guestCart = Cart::factory()->create(['session_token' => 'guest-token-123']);
        CartItem::factory()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'quantity' => 5,
        ]);

        Otp::factory()->withCode('654321')->create([
            'mobile' => '09123456789',
        ]);

        $response = $this->withHeader('X-Cart-Token', 'guest-token-123')
            ->postJson('/api/v1/auth/otp/verify', [
                'mobile' => '+989123456789',
                'code' => '۶۵۴۳۲۱',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.is_new', true)
            ->assertJsonPath('data.cart_merged', 1)
            ->assertJsonPath('data.user.mobile', '09123456789')
            ->assertJsonPath('data.user.role', UserRole::Customer->value);

        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'quantity' => 5,
        ]);

        // Replaying consumed OTP must fail
        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '09123456789',
            'code' => '654321',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::OtpInvalid->value);
    }

    public function test_otp_is_invalidated_after_five_wrong_attempts_and_expired_code_returns_otp_expired(): void
    {
        $otp = Otp::factory()->withCode('777888')->create([
            'mobile' => '09120001122',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'mobile' => '09120001122',
                'code' => '000000',
            ])
                ->assertUnprocessable()
                ->assertJsonPath('error.code', ErrorCode::OtpInvalid->value);
        }

        $otp->refresh();
        $this->assertSame(5, $otp->attempts);
        $this->assertNotNull($otp->used_at);

        // Even the real code must now fail
        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '09120001122',
            'code' => '777888',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::OtpInvalid->value);

        Otp::factory()->withCode('111222')->expired()->create([
            'mobile' => '09121112233',
        ]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '09121112233',
            'code' => '111222',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::OtpExpired->value);
    }

    public function test_inactive_account_is_forbidden_and_logout_revokes_token(): void
    {
        User::factory()->inactive()->create(['mobile' => '09124445566']);
        Otp::factory()->withCode('333444')->create(['mobile' => '09124445566']);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '09124445566',
            'code' => '333444',
        ])
            ->assertForbidden()
            ->assertJsonPath('error.code', ErrorCode::Forbidden->value);

        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $this->postJson('/api/v1/auth/logout')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', ErrorCode::Unauthenticated->value);

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('data.logged_out', true);

        $this->assertSame(0, PersonalAccessToken::query()->where('tokenable_id', $user->id)->count());
    }
}
