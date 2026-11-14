<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Oprávnění nad záznamem uživatele (`Users_Controller`).
 *
 * `own` tu neznamená „jsem to já“, ale **uživatel téhož člena**: stará
 * verze se ptá `acl_check_view('Users_Controller', 'users',
 * $user->member_id)` (`controllers/users.php:619`) a `AclService::can()`
 * porovnává předané `member_id` se `member_id` v relaci. Kdyby se tu
 * porovnávalo `id`, přišel by hlavní uživatel o další uživatele svého
 * člena.
 */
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
