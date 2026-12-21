<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * A numeric id longer than a bigint fails in the database, so every route
 * parameter is either bounded or known here to be a string.
 */
class RouteParametersTest extends TestCase
{
    /** Parameters that name a record by something other than its numeric id. */
    private const array STRING_KEYS = ['widget', 'table', 'filter', 'tenant'];

    public function test_every_route_parameter_is_a_bounded_number_or_a_known_string(): void
    {
        [$checked, $unbounded] = $this->parameters();

        $this->assertGreaterThan(0, $checked, 'No route has a parameter, so the test would measure nothing.');
        $this->assertSame(
            [],
            $unbounded,
            'Add the parameter to RECORD_KEYS of AppServiceProvider, or to STRING_KEYS here when it is no numeric id.',
        );
    }

    public function test_the_check_sees_a_parameter_nobody_bounded(): void
    {
        foreach (['app/v1/test-tickets/{ticket}', 'api/v1/test-devices/{device}', 'machine/v1/test-hosts/{host}'] as $uri) {
            Route::get($uri, static fn (): array => [])->withoutAuthorization('a throwaway route of a test');
        }

        Route::get('app/v1/test-numbers/{number}', static fn (): array => [])
            ->whereNumber('number')
            ->withoutAuthorization('a throwaway route of a test');
        Route::get('app/v1/test-members/{member}/widgets/{widget}', static fn (): array => [])
            ->withoutAuthorization('a throwaway route of a test');

        $this->assertSame([
            'app/v1/test-tickets/{ticket} {ticket}',
            'api/v1/test-devices/{device} {device}',
            'machine/v1/test-hosts/{host} {host}',
            'app/v1/test-numbers/{number} {number}',
        ], $this->parameters()[1]);
    }

    /** @return array{int, list<string>} how many parameters the surfaces have, and those with no bound */
    private function parameters(): array
    {
        $patterns = Route::getPatterns();
        $checked = 0;
        $unbounded = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (preg_match('#^(app|api|machine)/#', $route->uri()) !== 1) {
                continue;
            }

            foreach (array_filter($route->parameterNames(), is_string(...)) as $name) {
                $checked++;
                $pattern = $route->wheres[$name] ?? $patterns[$name] ?? '';
                $bounded = is_string($pattern)
                    && preg_match('/^\[0-9\]\{1,(\d+)\}$/', $pattern, $found) === 1
                    && (int) $found[1] <= 18;

                if (! $bounded && ! in_array($name, self::STRING_KEYS, true)) {
                    $unbounded[] = $route->uri().' {'.$name.'}';
                }
            }
        }

        return [$checked, $unbounded];
    }
}
