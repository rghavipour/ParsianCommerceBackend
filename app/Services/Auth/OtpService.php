<?php

namespace App\Services\Auth;

use App\Data\Auth\AuthSessionData;
use App\Enums\ErrorCode;
use App\Enums\UserRole;
use App\Exceptions\DomainException;
use App\Models\Otp;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\DB;

class OtpService
{
    public function __construct(
        private readonly SmsService $smsService,
        private readonly CartService $cartService,
    ) {}

    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /**
     * Generate a 6-digit OTP, store its HMAC hash, and queue encrypted SMS delivery.
     *
     * @return array{expires_in: int, resend_after: int}
     */
    public function requestOtp(string $mobile, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $ttlSeconds = (int) config('parsian.otp.ttl_seconds', 120);
        $resendAfter = (int) config('parsian.otp.resend_after_seconds', 60);
        $length = (int) config('parsian.otp.length', 6);

        $maxNumber = (10 ** $length) - 1;
        $code = str_pad((string) random_int(0, $maxNumber), $length, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($mobile, $code, $ipAddress, $userAgent, $ttlSeconds): void {
            Otp::query()
                ->where('mobile', $mobile)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            Otp::query()->create([
                'mobile' => $mobile,
                'code_hash' => self::hashCode($code),
                'attempts' => 0,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent !== null ? substr($userAgent, 0, 255) : null,
                'expires_at' => now()->addSeconds($ttlSeconds),
                'created_at' => now(),
            ]);

            $this->smsService->queueSms(
                mobile: $mobile,
                templateName: 'otp',
                params: ['code' => '***'],
                sensitiveParams: ['code' => $code],
            );
        });

        return [
            'expires_in' => $ttlSeconds,
            'resend_after' => $resendAfter,
        ];
    }

    /**
     * Verify OTP with HMAC & max-5-attempts enforcement, register customer if new, and merge guest cart.
     */
    public function verifyOtp(string $mobile, string $code, ?string $cartToken = null): AuthSessionData
    {
        /** @var Otp|null $otp */
        $otp = Otp::query()
            ->where('mobile', $mobile)
            ->unconsumed()
            ->latest('id')
            ->first();

        if ($otp === null) {
            throw new DomainException(ErrorCode::OtpInvalid);
        }

        if ($otp->isExpired()) {
            throw new DomainException(ErrorCode::OtpExpired);
        }

        $maxAttempts = (int) config('parsian.otp.max_attempts', 5);

        if ($otp->attempts >= $maxAttempts) {
            $otp->update(['used_at' => now()]);

            throw new DomainException(ErrorCode::OtpInvalid);
        }

        if (! hash_equals($otp->code_hash, self::hashCode($code))) {
            $newAttempts = $otp->attempts + 1;
            $otp->attempts = $newAttempts;

            if ($newAttempts >= $maxAttempts) {
                $otp->used_at = now();
            }

            $otp->save();

            throw new DomainException(ErrorCode::OtpInvalid);
        }

        return DB::transaction(function () use ($otp, $mobile, $cartToken): AuthSessionData {
            $otp->update(['used_at' => now()]);

            $user = User::query()->where('mobile', $mobile)->first();
            $isNew = false;

            if ($user === null) {
                $user = User::query()->create([
                    'mobile' => $mobile,
                    'role' => UserRole::Customer,
                    'is_active' => true,
                ]);
                $isNew = true;
            }

            if (! $user->is_active) {
                throw new DomainException(ErrorCode::Forbidden, (string) __('messages.account_inactive'));
            }

            $mergedItems = ($user->role === UserRole::Customer && $cartToken !== null)
                ? $this->cartService->mergeGuestCart($user, $cartToken)
                : 0;

            $expiresAt = $user->role?->isStaff()
                ? now()->addHours((int) config('parsian.tokens.staff_inactivity_hours', 8))
                : now()->addDays((int) config('parsian.tokens.customer_ttl_days', 30));

            $token = $user->createToken('api-token', ['*'], $expiresAt)->plainTextToken;

            return new AuthSessionData(
                token: $token,
                tokenType: 'Bearer',
                isNew: $isNew,
                cartMerged: $mergedItems,
                user: $user,
            );
        });
    }
}
