<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Support\Routing\AuthorizationWaiver;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pojistka na úplnost (5.5): každá routa, kterou aplikace nabízí, buď
 * ohlásí oprávnění přes `->can()`, nebo výslovně řekne, že žádné
 * nepotřebuje, a napíše proč.
 *
 * Stará verze má těch kontrol zhruba 400 rozsypaných po controllerech
 * a není jak poznat, že na některou se zapomnělo. Tenhle test je ten
 * způsob — a selže na routě, kterou někdo přidá bez rozhodnutí.
 */
class RouteAuthorizationTest extends TestCase
{
    /**
     * Co patří frameworku a balíčkům, ne aplikaci: zdraví, veřejný disk,
     * vývojové nástroje.
     *
     * Vyjmenované je tohle, ne naopak cesty aplikace: routa, která vznikne
     * mimo `/app/v1` — další verze API, stroje, captive portal — se tím
     * do dohledu dostane sama, místo aby mlčky propadla.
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

    /** @return list<string> routy bez rozhodnutí, ve tvaru `GET /cesta` */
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
