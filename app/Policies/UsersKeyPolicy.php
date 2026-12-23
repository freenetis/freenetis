<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UsersKey;
use App\Support\Tenancy\TenantPermissions;

/** An SSH key lets into the devices as the user who has it, so it is kept from who may less than its owner. */
class UsersKeyPolicy
{
    public function __construct(private readonly TenantPermissions $permissions) {}

    public function update(User $user, UsersKey $key, User $owner): bool
    {
        return $this->changes($user, 'users.keys.edit', 'users.keys.edit.own', $owner);
    }

    /** The old version asks the right to add one. */
    public function delete(User $user, UsersKey $key, User $owner): bool
    {
        return $this->changes($user, 'users.keys.delete', 'users.keys.delete.own', $owner)
            || $this->changes($user, 'users.keys.new', 'users.keys.new.own', $owner);
    }

    private function changes(User $user, string $all, string $own, User $owner): bool
    {
        return ! $owner->trashed()
            && match (true) {
                $owner->member_id === null => $user->is($owner),
                $user->can($all) => true,
                default => $owner->member_id === $user->member_id && $user->can($own),
            }
        && $this->permissions->covers($user, $owner);
    }
}
