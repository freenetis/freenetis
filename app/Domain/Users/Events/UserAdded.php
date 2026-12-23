<?php

declare(strict_types=1);

namespace App\Domain\Users\Events;

use App\Models\User;
use App\Support\Events\RecordEvent;

/** A member has another user; the main user comes with MemberCreated. */
final readonly class UserAdded extends RecordEvent
{
    public function __construct(User $user)
    {
        parent::__construct($user);
    }
}
