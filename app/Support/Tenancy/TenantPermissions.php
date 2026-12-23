<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Auth\Queries\GrantsInTenants;
use App\Models\User;

/**
 * A reader's permissions in every tenant, read once per request.
 *
 * A permission is asked where the question stands: in the tenant of the
 * record a policy decides about, else in the tenant written into, else (the
 * view "Vše") in every tenant read, so a listing shows a column of one
 * tenant's rights to the rows of no other. The rights of the installation are
 * those granted in team 0 and hold nowhere else.
 */
final class TenantPermissions
{
    public const int INSTALLATION = 0;

    /** @var array<int, array<int, array<string, true>>> user => tenant => permission names */
    private array $granted = [];

    public function __construct(
        private readonly Tenancy $tenancy,
        private readonly GrantsInTenants $grants,
    ) {}

    public function allows(User $user, string $permission): bool
    {
        $granted = $this->of($user);
        $current = $this->tenancy->current();
        $tenants = $current !== null ? [$current] : ($this->tenancy->visible() ?? []);

        return $tenants !== [] && array_all($tenants, fn (int $tenant): bool => $tenant !== self::INSTALLATION && isset($granted[$tenant][$permission]));
    }

    public function inInstallation(User $user, string $permission): bool
    {
        return isset($this->of($user)[self::INSTALLATION][$permission]);
    }

    /**
     * Whether the reader may everywhere what the other one may there, so that taking over their account would give them
     * nothing new. What one may only of one's own is no power over others.
     */
    public function covers(User $reader, User $other): bool
    {
        if ($reader->is($other)) {
            return true;
        }

        $held = $this->of($reader);

        return array_all($this->of($other), static fn (array $permissions, int $tenant): bool => array_all(
            array_keys($permissions),
            static fn (string $permission): bool => str_ends_with($permission, '.own') || isset($held[$tenant][$permission]),
        ));
    }

    /** @return list<int> the tenants the user has a role or a permission in */
    public function tenants(User $user): array
    {
        return array_values(array_filter(
            array_keys($this->of($user)),
            static fn (int $tenant): bool => $tenant !== self::INSTALLATION,
        ));
    }

    /**
     * Reads what several users may at once, where each would be asked about alone.
     *
     * @param  iterable<User>  $users
     */
    public function prepare(iterable $users): void
    {
        $missing = [];

        foreach ($users as $user) {
            if (! isset($this->granted[$user->id])) {
                $missing[] = $user->id;
            }
        }

        $this->granted += $missing === [] ? [] : $this->grants->ofAll($missing);
    }

    /** A role or a permission was given or taken. */
    public function forget(): void
    {
        $this->granted = [];
    }

    /** @return array<int, array<string, true>> */
    private function of(User $user): array
    {
        return $this->granted[$user->id] ??= $this->grants->ofAll([$user->id])[$user->id];
    }
}
