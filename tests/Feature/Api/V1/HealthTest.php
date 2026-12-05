<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_unified_envelope_and_request_id(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'data' => ['status', 'database', 'version', 'timestamp'],
                'meta' => ['request_id'],
            ])
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.database', 'up');
    }
}
