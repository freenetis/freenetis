<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AnswersForAddresses;

class StreetPolicy
{
    use AnswersForAddresses;

    public function viewOptions(User $user): bool
    {
        return $this->fillsAddresses($user);
    }

    public function create(User $user): bool
    {
        return $user->can('address_points.street.new');
    }
}
