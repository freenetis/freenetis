<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Member;
use App\Support\Events\RecordEvent;

/** The form of the member was saved: the person, the addresses, the lock or the affiliations. */
final readonly class MemberUpdated extends RecordEvent
{
    public function __construct(Member $member)
    {
        parent::__construct($member);
    }
}
