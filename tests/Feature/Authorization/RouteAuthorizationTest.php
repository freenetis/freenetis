<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Support\Routing\AuthorizationWaiver;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every route either declares its authorization through `->can()` or says
 * explicitly, with a reason, that it needs none.
 *
 * The legacy app had some 400 such checks scattered over controllers with
 * no way to tell a forgotten one; this fails on a route added without a
 * decision.
 */
class RouteAuthorizationTest extends TestCase
{
    /**
     * What belongs to the framework and packages: health, public disk, dev tools.
     *
     * These are listed, not the application's paths, so a route created
     * outside `/app/v1` comes under the guard by itself.
     */
    private const array FRAMEWORK = ['up', 'storage/', '_boost/', '_ignition/', 'sanctum/', 'telescope', 'horizon'];

    public function test_every_route_states_whether_it_authorizes(): void
    {
        $undecided = $this->undecided();

        $this->assertSame([], $undecided, implode("\n", array_merge(
            ['Routy bez autorizačního rozhodnutí — doplň `->can(...)`, nebo '
                ."->withoutAuthorization('proč'):"],
            $undecided,
        )));
    }

    public function test_a_route_outside_the_frontend_surface_needs_a_decision_too(): void
    {
        Route::get('machine/v1/test-undecided', fn (): null => null);

        $this->assertContains('GET /machine/v1/test-undecided', $this->undecided());
    }

    public function test_a_waiver_without_a_reason_does_not_count(): void
    {
        Route::post('app/v1/test-waiver', fn (): null => null)->withoutAuthorization('');

        $route = $this->routeFor('app/v1/test-waiver');

        $this->assertNull(AuthorizationWaiver::reasonFor($route));
    }

    public function test_a_route_that_declares_a_permission_counts_as_decided(): void
    {
        Route::post('app/v1/test-guarded', fn (): null => null)->can('members.edit');

        $this->assertSame(
            ['members.edit'],
            AuthorizationWaiver::abilitiesOf($this->routeFor('app/v1/test-guarded')),
        );
    }

    public function test_it_watches_the_routes_that_exist_today(): void
    {
        $this->assertNotEmpty($this->applicationRoutes());
    }

    private function routeFor(string $uri): RoutingRoute
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->uri() === $uri) {
                return $route;
            }
        }

        $this->fail("Routa {$uri} nevznikla.");
    }

    /** @return list<string> undecided routes, as `GET /path` */
    private function undecided(): array
    {
        $undecided = [];

        foreach ($this->applicationRoutes() as $route) {
            $abilities = AuthorizationWaiver::abilitiesOf($route);
            $waiver = AuthorizationWaiver::reasonFor($route);
            $inRequest = AuthorizationWaiver::authorizesInRequest($route);

            if ($abilities === [] && $waiver === null && ! $inRequest) {
                $undecided[] = $route->methods()[0].' /'.$route->uri();
            }
        }

        return $undecided;
    }

    /** @return list<RoutingRoute> */
    private function applicationRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! $this->belongsToFramework($route->uri())) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    private function belongsToFramework(string $uri): bool
    {
        foreach (self::FRAMEWORK as $foreign) {
            if ($uri === $foreign || str_starts_with($uri, $foreign)) {
                return true;
            }
        }

        return false;
    }
}
