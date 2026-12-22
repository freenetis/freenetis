<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AddressPoint;
use App\Models\User;
use App\Policies\Concerns\AnswersForAddresses;

class AddressPointPolicy
{
    use AnswersForAddresses;

    public function viewAny(User $user): bool
    {
        return $user->can('address_points.address_point.view');
    }

    public function view(User $user, AddressPoint $addressPoint): bool
    {
        return $this->viewAny($user);
    }

    /** Searching addresses while filling one: the register, and the points we have to who may see them. */
    public function viewOptions(User $user): bool
    {
        return $this->fillsAddresses($user);
    }

    /** An address without a street or a complete number. */
    public function createIncomplete(User $user): bool
    {
        return $user->can('address_points.invalid_address_point.new');
    }
}
