<?php

declare(strict_types=1);

namespace App\Domain\Users\Events;

use App\Models\User;
use App\Support\Events\RecordEvent;

/** A user is archived on their own; with a refused applicant it is ApplicantRefused that says so. */
final readonly class UserArchived extends RecordEvent
{
    public function __construct(User $user)
    {
        parent::__construct($user);
    }
}
