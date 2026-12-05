<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Group('System', weight: 0)]
class HealthController extends Controller
{
    /**
     * Check service health and database connectivity.
     */
    #[Response(200, type: 'array{data: array{status: string, database: string, version: string, timestamp: string}, meta: array{request_id: string}}')]
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'up';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $dbStatus = 'down';
        }

        return $this->successResponse([
            'status' => $dbStatus === 'up' ? 'ok' : 'degraded',
            'database' => $dbStatus,
            'version' => (string) config('scramble.info.version', '1.0.0'),
            'timestamp' => now()->toIso8601String(),
        ], $dbStatus === 'up' ? 200 : 503);
    }
}
