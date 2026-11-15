<?php

declare(strict_types=1);

namespace App\Support\Routing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;

/**
 * `->withoutAuthorization('proč')` — routa, která vědomě nic neautorizuje.
 *
 * Stará verze má zhruba 400 kontrol rozsypaných po controllerech a není jak
 * poznat, že na některou se zapomnělo. Nová má pravidlo: každá routa buď
 * ohlásí oprávnění přes `->can()`, nebo výslovně řekne, že žádné nepotřebuje
 * — a napíše proč. Test nad registrem rout to vynucuje (5.5).
 */
final class AuthorizationWaiver
{
    public const string ATTRIBUTE = 'authorization_waiver';

    public static function register(): void
    {
        Route::macro('withoutAuthorization', function (string $reason): Route {
            /** @var Route $this */
            $this->action[AuthorizationWaiver::ATTRIBUTE] = $reason;

            return $this;
        });
    }

    /** Důvod, proč routa nic neautorizuje, nebo null, když žádný nedala. */
    public static function reasonFor(Route $route): ?string
    {
        $reason = $route->getAction(self::ATTRIBUTE);

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    /**
     * Whether the route's controller action takes a form request that
     * authorizes for it.
     *
     * A route may state its decision in three ways: `->can()`, an explicit
     * waiver, or a form request whose `authorize()` runs before the action.
     * The guard over the route table has to know all three, or a route that
     * authorizes properly would read as one that forgot to.
     */
    public static function authorizesInRequest(Route $route): bool
    {
        $uses = $route->getAction('uses');

        if (! is_string($uses) || ! str_contains($uses, '@')) {
            return false;
        }

        [$controller, $method] = explode('@', $uses, 2);

        if (! class_exists($controller) || ! method_exists($controller, $method)) {
            return false;
        }

        foreach ((new ReflectionMethod($controller, $method))->getParameters() as $parameter) {
            if (self::authorizingRequest($parameter->getType())) {
                return true;
            }
        }

        return false;
    }

    private static function authorizingRequest(?ReflectionType $type): bool
    {
        if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return false;
        }

        $name = $type->getName();

        // `FormRequest` declares no `authorize()` of its own; Laravel calls
        // it only when the request defines one, so its presence is the
        // decision.
        return is_subclass_of($name, FormRequest::class) && method_exists($name, 'authorize');
    }

    /**
     * Oprávnění, která routa vyžaduje přes middleware `can:`.
     *
     * @return list<string>
     */
    public static function abilitiesOf(Route $route): array
    {
        $abilities = [];
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'can:')) {
                $abilities[] = substr($middleware, 4);
            }
        }

        return $abilities;
    }
}
