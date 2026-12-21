<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Auth\Queries\GrantsInTenants;
use App\Models\User;
use Closure;

/**
 * A reader's permissions in every tenant, read once per request.
 *
 * A permission is asked where the question stands: in the tenant of the
 * record a policy decides about, else in the tenant written into, else (the
 * view "Vše") in any tenant read. The rights of the installation are those
 * granted in team 0 and hold nowhere else.
 */
final class TenantPermissions
{
    public const int INSTALLATION = 0;

    /** @var array<int, array<int, array<string, true>>> user => tenant => permission names */
    private array $granted = [];

    /** @var list<int> the tenants of the records being decided about, innermost last */
    private array $subjects = [];

    public function __construct(
        private readonly Tenancy $tenancy,
        private readonly GrantsInTenants $grants,
    ) {}

    public function allows(User $user, string $permission): bool
    {
        $granted = $this->of($user);
        $tenants = $this->subjects !== [] ? [end($this->subjects)] : ($this->tenancy->visible() ?? []);

        return array_any($tenants, fn (int $tenant): bool => $tenant !== self::INSTALLATION && isset($granted[$tenant][$permission]));
    }

    public function inInstallation(User $user, string $permission): bool
    {
        return isset($this->of($user)[self::INSTALLATION][$permission]);
    }

    /** @return list<int> the tenants the user has a role or a permission in */
    public function tenants(User $user): array
    {
        return array_values(array_filter(
            array_keys($this->of($user)),
            static fn (int $tenant): bool => $tenant !== self::INSTALLATION,
        ));
    }

    /** The tenant of the record being decided about, if any. */
    public function subject(): ?int
    {
        return $this->subjects === [] ? null : end($this->subjects);
    }

    /**
     * Asks every permission in the tenant of a record while a policy decides about it.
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

    /** A role or a permission was given or taken. */
    public function forget(): void
    {
        $this->granted = [];
    }

    /** @return array<int, array<string, true>> */
    private function of(User $user): array
    {
        return $this->granted[$user->id] ??= $this->grants->of($user);
    }
}
