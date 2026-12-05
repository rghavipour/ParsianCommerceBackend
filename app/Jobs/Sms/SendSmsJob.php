<?php

namespace App\Jobs\Sms;

use App\Enums\SmsStatus;
use App\Models\SmsLog;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendSmsJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600, 10800];

    /**
     * @param  array<string, mixed>  $sensitiveParams  Transient encrypted payload never persisted in sms_logs or logs
     */
    public function __construct(
        public readonly int $smsLogId,
        public readonly array $sensitiveParams = [],
    ) {}

    public function handle(): void
    {
        $smsLog = SmsLog::query()->find($this->smsLogId);

        if ($smsLog === null || $smsLog->status === SmsStatus::Sent) {
            return;
        }

        try {
            $driver = (string) config('parsian.sms.driver', 'log');

            if ($driver === 'log') {
                Log::info('Parsian SMS dispatched (log driver)', [
                    'sms_log_id' => $smsLog->id,
                    'mobile' => $smsLog->mobile,
                    'template' => $smsLog->template_name,
                    'params' => $smsLog->params,
                ]);
            }

            $smsLog->update([
                'status' => SmsStatus::Sent,
                'provider_message_id' => 'log-'.$smsLog->id,
                'error_details' => null,
                'sent_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $smsLog->increment('retry_count');
            $smsLog->update([
                'status' => SmsStatus::Failed,
                'error_details' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
