<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AddressPoint;
use App\Models\User;

class AddressPointPolicy
{
    public function view(User $user, AddressPoint $addressPoint): bool
    {
        return $user->can('address_points.address_point.view');
    }
}
