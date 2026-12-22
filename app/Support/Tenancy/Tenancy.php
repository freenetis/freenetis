<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Closure;
use Illuminate\Database\ConnectionResolverInterface;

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

    /** Whether the tenants read are those of several the reader has the right in. */
    private bool $narrowed = false;

    /** @var list<int> the tenants of the records being decided about, innermost last */
    private array $subjects = [];

    public function __construct(
        private readonly ConnectionResolverInterface $database,
    ) {}

    /** @return list<int>|null the tenants read, null for the whole installation */
    public function visible(): ?array
    {
        return $this->visible;
    }

    /** Whether the reader asks several tenants and is answered of those where they may: one of them may be left. */
    public function isNarrowed(): bool
    {
        return $this->narrowed;
    }

    /** The tenant written into: the only one read. */
    public function writing(): ?int
    {
        return $this->visible !== null && count($this->visible) === 1 ? $this->visible[0] : null;
    }

    /**
     * The tenant a question is about: that of the record a policy decides about, else the one written into.
     * In the view "Vše" of several tenants, outside a record, none.
     */
    public function current(): ?int
    {
        return $this->subjects === [] ? $this->writing() : end($this->subjects);
    }

    /**
     * Asks in the tenant of a record while a policy decides about it: its permissions, settings and modules. The
     * tenants read stay, so a listing of "Vše" decides about each row without a query.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function about(int $tenant, Closure $callback): mixed
    {
        $this->subjects[] = $tenant;

        try {
            return $callback();
        } finally {
            array_pop($this->subjects);
        }
    }

    /**
     * Whether a question holds in at least one tenant read, asked in each: what may be offered in the view "Vše", such
     * as a new record whose tenant is chosen next. Outside "Vše" of several tenants it is the question itself.
     *
     * @param  Closure(): bool  $question
     */
    public function inAny(Closure $question): bool
    {
        if ($this->current() !== null || $this->visible === null || count($this->visible) < 2) {
            return $question();
        }

        return array_any($this->visible, fn (int $tenant): bool => $this->about($tenant, $question));
    }

    /** The tenant of the record being decided about, if any. */
    public function subject(): ?int
    {
        return $this->subjects === [] ? null : end($this->subjects);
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
     * Of the several tenants read, only those where the reader has the right a route asks for.
     *
     * @template T
     *
     * @param  array<int>  $tenants
     * @param  Closure(): T  $callback
     * @return T
     */
    public function narrow(array $tenants, Closure $callback): mixed
    {
        return $this->switched(array_values(array_unique($tenants)), $callback, true);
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

    /**
     * Takes up the tenants a queued job was dispatched in, none included: the queue carries them in the context.
     *
     * @param  list<int>|null  $tenants
     */
    public function resume(?array $tenants): void
    {
        $this->visible = $tenants;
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
    private function switched(?array $visible, Closure $callback, bool $narrowed = false): mixed
    {
        $previous = $this->visible;
        $before = $this->narrowed;
        if ($visible === $previous && $narrowed === $before) {
            return $callback();
        }

        $this->visible = $visible;
        $this->narrowed = $narrowed;
        $this->apply();

        try {
            return $callback();
        } finally {
            $this->visible = $previous;
            $this->narrowed = $before;
            $this->apply();
        }
    }

    private function apply(): void
    {
        // Asked for only here: the registrar opens the connection of its cache while it is built, which leads to this class.
        setPermissionsTeamId($this->writing());
        $this->database->connection()->statement(
            "SELECT set_config('freenetis.tenant', ?, false), set_config('freenetis.tenants', ?, false)",
            [(string) ($this->writing() ?? ''), implode(',', $this->visible ?? [])],
        );
    }
}
