<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorsAndApiResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_cors_preflight_allows_nuxt_origin_with_credentials(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Authorization, Content-Type',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_api_routes_always_return_json_without_accept_header(): void
    {
        $response = $this->get('/api/v1/user/profile');

        $response->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }
}
