<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * `/app/v1` runs in the `web` group so Laravel guards session and CSRF,
 * which the legacy app ignored; this guards that the routes are really
 * there and that an error arrives as JSON.
 *
 * Sanctum is left out on purpose: the frontend calls from the Next server,
 * whose fetch sends neither `Origin` nor `Referer`, so Sanctum would
 * ignore the session.
 */
class AppSurfaceTest extends TestCase
{
    public function test_it_runs_every_app_route_with_session_and_csrf(): void
    {
        // Middleware groups are registered by the HTTP kernel, so a request goes first.
        $this->post('/app/v1/login');

        $routes = array_filter(
            Route::getRoutes()->getRoutes(),
            static fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'app/v1/'),
        );

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = Route::gatherRouteMiddleware($route);

            $this->assertContains(StartSession::class, $middleware, $route->uri());
            $this->assertContains(PreventRequestForgery::class, $middleware, $route->uri());
        }
    }

    /**
     * An unexpected error on `/app/*` is JSON too.
     *
     * The request sends no `Accept` header on purpose: the answer must be JSON
     * because the path is `/app/*`, not because somebody asked. An HTML error
     * page would reach the Next server as a bare invalid status code.
     */
    public function test_an_unexpected_failure_on_the_app_surface_is_json_too(): void
    {
        Route::middleware('web')
            ->get('app/v1/test-breaks', function (): never {
                throw new RuntimeException('něco prasklo');
            })
            ->withoutAuthorization('jen pro test chybové odpovědi');

        $response = $this->get('/app/v1/test-breaks');

        $response->assertStatus(500);

        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('content-type'),
        );
        $this->assertIsArray($response->json());
    }

    public function test_it_answers_a_refused_login_as_json_not_as_an_html_page(): void
    {
        $response = $this->post('/app/v1/login', ['username' => '', 'password' => '']);

        $response->assertStatus(422);

        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('content-type'),
        );
    }
}
