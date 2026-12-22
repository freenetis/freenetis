<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\Member;
use App\Models\User;

/** Who fills an address in some form may search what it is filled from. */
trait AnswersForAddresses
{
    private function fillsAddresses(User $user): bool
    {
        return $user->can('create', Member::class) || $user->can('editAnyAddress', Member::class);
    }
}
