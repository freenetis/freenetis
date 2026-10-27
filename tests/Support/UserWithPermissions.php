<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Member;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Uživatel, který má právě tahle oprávnění a žádná jiná. */
trait UserWithPermissions
{
    private function userWith(string ...$permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->createOne(['member_id' => Member::factory()]);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $user->givePermissionTo($permissions);

        return $user;
    }
}
