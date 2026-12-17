<?php

declare(strict_types=1);

namespace App\Support\Routing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;

/**
 * `->withoutAuthorization('why')`: a route states that it authorizes nothing on purpose. Every route either names
 * its permission through `->can()` or says this, and a test over the route register enforces it.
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

    public static function reasonFor(Route $route): ?string
    {
        $reason = $route->getAction(self::ATTRIBUTE);

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    /** A form request with `authorize()` is the third way a route states its decision, beside `->can()` and a waiver. */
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

        // `FormRequest` declares no `authorize()` of its own, so its presence on the request is the decision.
        return is_subclass_of($name, FormRequest::class) && method_exists($name, 'authorize');
    }

    /** @return list<string> the abilities of the route's `can:` middleware */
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
