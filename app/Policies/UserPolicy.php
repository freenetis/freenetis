<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** `own` means a user of the reader's member, not the reader alone. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.view', 'users.view.own', $subject);
    }

    public function create(User $user): bool
    {
        return $user->can('users.new');
    }

    public function update(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.edit', 'users.edit.own', $subject);
    }

    public function delete(User $user, User $subject): bool
    {
        return $this->allows($user, 'users.delete', 'users.delete.own', $subject);
    }

    private function allows(User $user, string $all, string $own, User $subject): bool
    {
        if ($user->can($all)) {
            return true;
        }

        return $user->can($own) && $subject->member_id === $user->member_id;
    }
}
