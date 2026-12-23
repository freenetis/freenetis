<?php

declare(strict_types=1);

namespace App\Domain\Users\Events;

use App\Models\User;
use App\Support\Events\RecordEvent;

/** A user archived on their own is back. */
final readonly class UserRestored extends RecordEvent
{
    public function __construct(User $user)
    {
        parent::__construct($user);
    }
}
