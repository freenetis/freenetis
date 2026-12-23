<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Users\Queries\UserTenants;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * A route about one record runs in the record's tenant: its policy, its form
 * (what `exists` and `unique` see, what a choice offers) and what it writes.
 * In the view "Vše" a record of any tenant read opens, edits and archives so.
 *
 * A route about a kind of record (`->can('viewAny', Vlan::class)`) reads in
 * "Vše" only the tenants where its ability holds, so a listing shows no row
 * of a tenant where the reader has a role but not the right to the listing.
 */
final readonly class NarrowTenants
{
    /** The one tenant the answer is of - the record's, or the only one with the right - said only in "Vše" of several tenants. */
    public const string RECORD = 'X-Freenetis-Record-Tenant';

    public function __construct(private Tenancy $tenancy, private UserTenants $users) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        if (! $route instanceof Route) {
            return $next($request);
        }

        $tenant = $this->tenantOf($route);
        if ($tenant !== null) {
            $among = count($this->tenancy->visible() ?? []) > 1;
            $response = $this->tenancy->within($tenant, static fn (): Response => $next($request));

            return $among ? $this->saying($tenant, $response) : $response;
        }

        $visible = $this->tenancy->visible() ?? [];
        $user = $request->user();
        $abilities = $this->classAbilities($route);
        if (count($visible) < 2 || ! $user instanceof User || $abilities === []) {
            return $next($request);
        }

        $permitted = array_values(array_filter($visible, fn (int $tenant): bool => $this->tenancy->about(
            $tenant,
            static fn (): bool => array_all($abilities, static fn (array $ability): bool => Gate::forUser($user)->allows(...$ability)),
        )));

        $response = $this->tenancy->narrow($permitted, static fn (): Response => $next($request));

        return count($permitted) === 1 ? $this->saying($permitted[0], $response) : $response;
    }

    private function saying(int $tenant, Response $response): Response
    {
        $response->headers->set(self::RECORD, Tenant::query()->whereKey($tenant)->first(['id', 'slug'])?->slug);

        return $response;
    }

    /** The tenant of the records the route names; records of two tenants are not found together. A user of no member is of none. */
    private function tenantOf(Route $route): ?int
    {
        $tenants = [];
        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model && isset(class_uses_recursive($parameter)[BelongsToTenant::class])) {
                $tenant = $parameter->getAttribute('tenant_id');
                $tenants[] = is_int($tenant) ? $tenant : null;
            } elseif ($parameter instanceof User && $parameter->member_id !== null) {
                $tenants[] = $this->users->answeredIn($parameter);
            }
        }

        abort_if(count(array_unique($tenants)) > 1, 404);

        return $tenants[0] ?? null;
    }

    /**
     * The `can:` abilities of the route asked about a kind of record, with their arguments as the route gives them.
     *
     * @return list<array{string, list<mixed>}>
     */
    private function classAbilities(Route $route): array
    {
        $abilities = [];

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware) || ! str_starts_with($middleware, 'can:')) {
                continue;
            }

            $parts = explode(',', substr($middleware, 4));
            $ability = array_shift($parts);
            $arguments = array_map(static fn (string $part): mixed => class_exists($part) ? $part : $route->parameter($part, $part), $parts);

            if ($arguments !== [] && is_string($arguments[0]) && class_exists($arguments[0])) {
                $abilities[] = [$ability, $arguments];
            }
        }

        return $abilities;
    }
}
