<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Member;
use App\Support\Events\RecordEvent;

/** A refused applicant is back from the archive, with their users and devices. */
final readonly class MemberRestored extends RecordEvent
{
    public function __construct(Member $member)
    {
        parent::__construct($member);
    }
}
