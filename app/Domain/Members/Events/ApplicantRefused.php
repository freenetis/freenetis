<?php

declare(strict_types=1);

namespace App\Domain\Members\Events;

use App\Models\Affiliation;

/** The application is refused: the member is archived, or stays with other operators only. */
final readonly class ApplicantRefused extends MembershipEvent
{
    public function __construct(Affiliation $affiliation, public bool $isArchived)
    {
        parent::__construct($affiliation);
    }
}
