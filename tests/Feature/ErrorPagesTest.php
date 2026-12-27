<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);

        Route::get('/_test/error/{code}', function (int $code) {
            abort($code, 'Sensitive internal detail that must never leak');
        });
    }

    public static function knownErrorStatuses(): array
    {
        return [
            [400, 'Bad request'],
            [401, 'Authentication required'],
            [403, 'Access denied'],
            [404, 'Page not found'],
            [419, 'Session expired'],
            [429, 'Too many requests'],
            [500, 'Something went wrong'],
            [502, 'Bad gateway'],
            [503, 'Service unavailable'],
            [504, 'Gateway timeout'],
        ];
    }

    #[DataProvider('knownErrorStatuses')]
    public function test_known_error_status_renders_unified_error_page(int $status, string $heading): void
    {
        $response = $this->get('/_test/error/'.$status);

        $response->assertStatus($status);
        $response->assertSee((string) $status);
        $response->assertSee($heading);
        $response->assertSee('Back to home');
        $response->assertSee('Go back');
        $response->assertDontSee('Sensitive internal detail that must never leak');
        $response->assertDontSee('/build/assets');
        $response->assertDontSee('fonts.googleapis.com');
        $response->assertDontSee('cdnjs.cloudflare.com');
    }

    public function test_unknown_4xx_status_uses_generic_fallback(): void
    {
        $response = $this->get('/_test/error/418');

        $response->assertStatus(418);
        $response->assertSee('418');
        $response->assertSee('Request error');
        $response->assertSee('Back to home');
        $response->assertDontSee('Sensitive internal detail that must never leak');
    }

    public function test_unknown_5xx_status_uses_generic_fallback(): void
    {
        $response = $this->get('/_test/error/507');

        $response->assertStatus(507);
        $response->assertSee('507');
        $response->assertSee('Server error');
        $response->assertSee('Back to home');
        $response->assertDontSee('Sensitive internal detail that must never leak');
    }

    public function test_real_missing_route_returns_404_custom_page(): void
    {
        $response = $this->get('/this-route-definitely-does-not-exist');

        $response->assertStatus(404);
        $response->assertSee('Page not found');
        $response->assertSee('Back to home');
    }

    public function test_json_requests_still_receive_json_error_responses(): void
    {
        $response = $this->getJson('/_test/error/404');

        $response->assertStatus(404);
        $response->assertHeader('content-type', 'application/json');
        $response->assertJsonStructure(['message']);
    }
}
