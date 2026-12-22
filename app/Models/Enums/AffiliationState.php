<?php

declare(strict_types=1);

namespace App\Models\Enums;

use App\Models\Affiliation;

/** Read from the type of the affiliation; the cases stand in the order in which one affiliation leads the others. */
enum AffiliationState: string
{
    case Active = 'active';
    case Applicant = 'applicant';
    case Former = 'former';

    public static function ofType(?int $type): self
    {
        return match ($type) {
            Affiliation::APPLICANT => self::Applicant,
            Affiliation::FORMER => self::Former,
            default => self::Active,
        };
    }

    /** The place of the state among the others: the lowest leads. */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
