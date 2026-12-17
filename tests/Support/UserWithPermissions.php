<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Member;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use PHPUnit\Framework\Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * A user with exactly these permissions and no others.
 *
 * A name outside the catalogue is refused: spatie answers "may not" for an
 * unknown permission, so a typo in a policy looks like working
 * authorization, and a test making up its own name would hide it.
 */
trait UserWithPermissions
{
    protected function userWith(string ...$permissions): User
    {
        return $this->grant(
            User::factory()->createOne(['member_id' => Member::factory()]),
            ...$permissions,
        );
    }

    /**
     * The same, for a user the test made itself — one belonging to the
     * member whose page is being read, which is what an `own` right is
     * about.
     */
    protected function grant(User $user, string ...$permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $catalogue = app(PermissionSeeder::class)->catalogue();

        foreach ($permissions as $permission) {
            Assert::assertContains($permission, $catalogue, "Oprávnění `{$permission}` není v katalogu (docs/permissions).");
            Permission::findOrCreate($permission);
        }

        $user->givePermissionTo($permissions);

        return $user;
    }
}
