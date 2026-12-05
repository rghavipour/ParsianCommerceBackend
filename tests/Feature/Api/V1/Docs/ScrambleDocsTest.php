<?php

namespace Tests\Feature\Api\V1\Docs;

use Tests\TestCase;

class ScrambleDocsTest extends TestCase
{
    public function test_scramble_ui_and_openapi_json_document_phase_one_endpoints_in_english(): void
    {
        $this->get('/docs/api')->assertOk();

        $jsonResponse = $this->getJson('/docs/api.json');
        $jsonResponse->assertOk();

        $rawJson = (string) $jsonResponse->getContent();
        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $rawJson);

        $paths = array_keys($jsonResponse->json('paths', []));

        foreach ([
            '/v1/health',
            '/v1/auth/otp/request',
            '/v1/auth/otp/verify',
            '/v1/auth/logout',
            '/v1/me',
            '/v1/provinces',
            '/v1/provinces/{province}/cities',
            '/v1/categories',
            '/v1/categories/{slug}',
            '/v1/products',
            '/v1/products/{slug}',
            '/v1/units',
            '/v1/cart',
            '/v1/cart/items',
            '/v1/cart/items/{item}',
            '/v1/cart/merge',
        ] as $expectedPath) {
            $this->assertContains($expectedPath, $paths);
        }
    }
}
