<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * بررسی وضعیت سلامت سرویس و اتصال به پایگاه‌داده
     */
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'up';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $dbStatus = 'down';
        }

        return response()->json([
            'success' => $dbStatus === 'up',
            'message' => $dbStatus === 'up'
                ? 'سرویس با موفقیت در دسترس است.'
                : 'اتصال به پایگاه‌داده برقرار نیست.',
            'data' => [
                'status' => $dbStatus === 'up' ? 'ok' : 'degraded',
                'database' => $dbStatus,
                'version' => (string) config('scramble.info.version', '1.0.0'),
                'timestamp' => now()->toIso8601String(),
            ],
        ], $dbStatus === 'up' ? 200 : 503);
    }
}
