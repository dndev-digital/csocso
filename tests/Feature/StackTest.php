<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StackTest extends TestCase
{
    #[Test]
    public function health_endpoint_returns_json(): void
    {
        $this->get('/api/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    #[Test]
    #[DataProvider('frontendPaths')]
    public function frontend_routes_serve_the_spa(string $path): void
    {
        $this->withoutVite();

        $this->get($path)->assertOk()->assertViewIs('app')->assertSee('id="app"', false);
    }

    #[Test]
    #[DataProvider('unknownApiPaths')]
    public function unknown_api_routes_return_json_instead_of_the_spa(string $path): void
    {
        $this->get($path)->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    /** @return array<string, array{string}> */
    public static function frontendPaths(): array
    {
        return ['home' => ['/'], 'championship' => ['/championships/123']];
    }

    /** @return array<string, array{string}> */
    public static function unknownApiPaths(): array
    {
        return ['root' => ['/api'], 'missing' => ['/api/missing'], 'nested' => ['/api/missing/nested']];
    }
}
