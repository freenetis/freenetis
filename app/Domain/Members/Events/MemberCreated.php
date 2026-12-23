<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Member;
use App\Support\Events\RecordEvent;

/** A new member with their main user, an applicant or a member already. */
final readonly class MemberCreated extends RecordEvent
{
    public function __construct(Member $member)
    {
        parent::__construct($member);
    }
}
