<?php

namespace Tests\Feature;

use Tests\TestCase;

class StackTest extends TestCase
{
    public function test_health_endpoint_returns_json(): void
    {
        $this->get('/api/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_frontend_routes_serve_the_spa(): void
    {
        $this->withoutVite();

        foreach (['/', '/championships/123'] as $path) {
            $this->get($path)->assertOk()->assertViewIs('app')->assertSee('id="app"', false);
        }
    }

    public function test_unknown_api_routes_return_json_instead_of_the_spa(): void
    {
        foreach (['/api', '/api/missing', '/api/missing/nested'] as $path) {
            $this->get($path)->assertNotFound()->assertHeader('Content-Type', 'application/json');
        }
    }
}
