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
 * Stará verze CSRF neřeší vůbec (5.4). `/app/v1` proto běží ve skupině
 * `web`, kde session i token hlídá Laravel — samotné ověření je jeho věc
 * (v testech ho záměrně přeskakuje), tady se hlídá, že tam ty routy
 * opravdu jsou a že chyba dojde jako JSON.
 *
 * Sanctum tu není schválně: frontend sahá na backend ze serveru Nextu
 * a jeho fetch neposílá `Origin` ani `Referer`, podle kterých Sanctum
 * rozhoduje, jestli je požadavek „od frontendu“ — session by ignoroval.
 */
class AppSurfaceTest extends TestCase
{
    public function test_it_runs_every_app_route_with_session_and_csrf(): void
    {
        // Skupiny middlewaru registruje až HTTP kernel, takže napřed požadavek.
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
     * Neočekávaná chyba je na `/app/*` taky JSON (ERR-01).
     *
     * Požadavek záměrně nežádá JSON hlavičkou `Accept`: frontend sahá na
     * backend ze serveru Nextu a odpověď musí být JSON proto, že jde
     * o `/app/*`, ne proto, že si o ni někdo řekl. HTML stránka s chybou
     * by u něj skončila jako „neplatný stavový kód" bez jediného slova
     * o tom, co se stalo.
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
