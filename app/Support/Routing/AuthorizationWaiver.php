<?php

declare(strict_types=1);

namespace App\Support\Routing;

use Illuminate\Routing\Route;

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
