<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * The tenants a request of the frontend reads: the one its address names, or
 * (the view "Vše") every tenant the reader has a role in that is not
 * archived. A name of no such tenant (renamed, archived, unknown, or one the
 * reader has no role in) reads as "Vše", so an old link still opens.
 */
final readonly class ResolveTenant
{
    public const string HEADER = 'X-Freenetis-Tenant';

    /** The request attribute with the tenants the reader may choose from. */
    public const string READABLE = 'freenetis.readable_tenants';

    /** The request attribute with the tenant the address chose, or null for "Vše". */
    public const string CHOSEN = 'freenetis.chosen_tenant';

    public function __construct(private Tenancy $tenancy, private TenantPermissions $permissions) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $this->permissions->forget();

        $route = $request->route();
        $slug = null;
        if ($route instanceof Route) {
            $slug = $route->parameter('tenant');
            $route->forgetParameter('tenant');
        }

        $user = $request->user();
        $mine = $user instanceof User ? $this->permissions->tenants($user) : [];
        /** @var Collection<int, Tenant> $readable */
        $readable = $mine === [] ? new Collection : Tenant::query()->whereKey($mine)->orderBy('name')->orderBy('id')->get(['id', 'slug', 'name', 'color', 'short']);
        $chosen = is_string($slug) ? $readable->firstWhere('slug', $slug) : null;
        $visible = $chosen instanceof Tenant ? [$chosen->id] : $readable->map(static fn (Tenant $tenant): int => $tenant->id)->all();

        $request->attributes->set(self::READABLE, $readable);
        $request->attributes->set(self::CHOSEN, $chosen);

        $response = $this->tenancy->among($visible, static fn (): Response => $next($request));
        $response->headers->set(self::HEADER, $chosen instanceof Tenant ? $chosen->slug : '');

        return $response;
    }
}
