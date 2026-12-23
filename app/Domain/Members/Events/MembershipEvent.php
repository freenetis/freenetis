<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Affiliation;
use App\Support\Events\RecordEvent;

/** Something happened to what a member is to one operator. */
abstract readonly class MembershipEvent extends RecordEvent
{
    public int $memberId;

    public int $operatorId;

    public function __construct(Affiliation $affiliation)
    {
        parent::__construct($affiliation);

        $this->memberId = $affiliation->member_id;
        $this->operatorId = $affiliation->operator_id;
    }
}
