<?php

namespace App\Services\Sms;

use App\Enums\ErrorCode;
use App\Enums\SmsStatus;
use App\Exceptions\DomainException;
use App\Jobs\Sms\SendSmsJob;
use App\Models\SmsLog;

class SmsService
{
    /**
     * Queue an SMS notification after transaction commit, masking sensitive parameters like OTP codes.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $sensitiveParams
     */
    public function queueSms(
        string $mobile,
        string $templateName,
        array $params = [],
        array $sensitiveParams = [],
        ?int $userId = null,
        ?int $orderId = null,
    ): SmsLog {
        $maskedParams = $this->maskSensitiveParams($params, array_keys($sensitiveParams));

        $smsLog = SmsLog::query()->create([
            'user_id' => $userId,
            'order_id' => $orderId,
            'mobile' => $mobile,
            'template_name' => $templateName,
            'params' => $maskedParams,
            'status' => SmsStatus::Pending,
            'retry_count' => 0,
            'created_at' => now(),
        ]);

        SendSmsJob::dispatch($smsLog->id, $sensitiveParams)->afterCommit();

        return $smsLog;
    }

    /**
     * Re-queue a failed non-OTP SMS log for delivery without changing order state.
     */
    public function retryFailed(SmsLog $smsLog): SmsLog
    {
        if ($smsLog->status !== SmsStatus::Failed) {
            throw new DomainException(ErrorCode::InvalidState, (string) __('admin.notifications.sms_retry_invalid'));
        }

        $smsLog->update([
            'status' => SmsStatus::Pending,
            'error_details' => null,
        ]);

        SendSmsJob::dispatch($smsLog->id)->afterCommit();

        return $smsLog->fresh() ?? $smsLog;
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  list<string>  $sensitiveKeys
     * @return array<string, mixed>
     */
    private function maskSensitiveParams(array $params, array $sensitiveKeys): array
    {
        foreach ($sensitiveKeys as $key) {
            $params[$key] = '***';
        }

        if (array_key_exists('code', $params)) {
            $params['code'] = '***';
        }

        return $params;
    }
}
