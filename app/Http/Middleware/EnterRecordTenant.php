<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * A route about one record runs in the record's tenant: its policy, its form
 * (what `exists` and `unique` see, what a choice offers) and what it writes.
 * In the view "Vše" a record of any tenant read opens, edits and archives so.
 */
final readonly class EnterRecordTenant
{
    public function __construct(private Tenancy $tenancy) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $tenant = $route instanceof Route ? $this->tenantOf($route) : null;

        return $tenant === null
            ? $next($request)
            : $this->tenancy->within($tenant, static fn (): Response => $next($request));
    }

    /** The tenant of the first record the route names. */
    private function tenantOf(Route $route): ?int
    {
        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model && isset(class_uses_recursive($parameter)[BelongsToTenant::class])) {
                $tenant = $parameter->getAttribute('tenant_id');

                return is_int($tenant) ? $tenant : null;
            }
        }

        return null;
    }
}
