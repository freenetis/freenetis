<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Affiliation;

/** The membership has its last day, which has not passed yet. */
final readonly class MembershipEndPlanned extends MembershipEvent
{
    public function __construct(Affiliation $affiliation, public string $lastDay)
    {
        parent::__construct($affiliation);
    }
}
