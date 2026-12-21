<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Closure;
use Illuminate\Database\ConnectionResolverInterface;
use Spatie\Permission\PermissionRegistrar;

/**
 * The tenants a request reads and the one it writes into.
 *
 * Unset, it is the installation: nothing is filtered and nothing of a tenant
 * is written. One tenant is read and written; several (the view "Vše") are
 * read only. The connection variables `freenetis.tenant` and
 * `freenetis.tenants` follow it, as the default of `tenant_id` reads them,
 * and so does the team spatie gives a role or a permission in.
 */
final class Tenancy
{
    /** @var list<int>|null */
    private ?array $visible = null;

    public function __construct(
        private readonly ConnectionResolverInterface $database,
        private readonly PermissionRegistrar $permissions,
    ) {}

    /** @return list<int>|null the tenants read, null for the whole installation */
    public function visible(): ?array
    {
        return $this->visible;
    }

    /** The tenant written into: the only one read. */
    public function writing(): ?int
    {
        return $this->visible !== null && count($this->visible) === 1 ? $this->visible[0] : null;
    }

    public function isInstallation(): bool
    {
        return $this->visible === null;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function within(Tenant|int $tenant, Closure $callback): mixed
    {
        return $this->among([$tenant instanceof Tenant ? $tenant->id : $tenant], $callback);
    }

    /**
     * @template T
     *
     * @param  array<int>  $tenants
     * @param  Closure(): T  $callback
     * @return T
     */
    public function among(array $tenants, Closure $callback): mixed
    {
        return $this->switched(array_values(array_unique($tenants)), $callback);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function installation(Closure $callback): mixed
    {
        return $this->switched(null, $callback);
    }

    /**
     * Every tenant, the archived ones too: for what belongs to a user wherever it lies, such as the member a login
     * is refused for.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function everywhere(Closure $callback): mixed
    {
        /** @var list<int> $tenants */
        $tenants = Tenant::withTrashed()->orderBy('id')->pluck('id')->all();

        return $this->among($tenants, $callback);
    }

    /** Enters a tenant for the rest of a process that serves no requests, such as a seeder or a test. */
    public function enter(Tenant|int $tenant): void
    {
        $this->visible = [$tenant instanceof Tenant ? $tenant->id : $tenant];
        $this->apply();
    }

    /** Sets the variables again on a connection that was opened anew. */
    public function reapply(): void
    {
        if ($this->visible !== null) {
            $this->apply();
        }
    }

    /**
     * @template T
     *
     * @param  list<int>|null  $visible
     * @param  Closure(): T  $callback
     * @return T
     */
    private function switched(?array $visible, Closure $callback): mixed
    {
        $previous = $this->visible;
        if ($visible === $previous) {
            return $callback();
        }

        $this->visible = $visible;
        $this->apply();

        try {
            return $callback();
        } finally {
            $this->visible = $previous;
            $this->apply();
        }
    }

    private function apply(): void
    {
        $this->permissions->setPermissionsTeamId($this->writing());
        $this->database->connection()->statement(
            "SELECT set_config('freenetis.tenant', ?, false), set_config('freenetis.tenants', ?, false)",
            [(string) ($this->writing() ?? ''), implode(',', $this->visible ?? [])],
        );
    }
}
