<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A request of the frontend reads the tenants that are not archived. */
final readonly class EnterTenants
{
    public function __construct(private Tenancy $tenancy) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $tenants = Tenant::query()->orderBy('id')->get(['id'])->map(static fn (Tenant $tenant): int => $tenant->id)->values()->all();

        return $this->tenancy->among($tenants, static fn (): Response => $next($request));
    }
}
