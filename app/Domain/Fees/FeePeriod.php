<?php

declare(strict_types=1);

namespace App\Domain\Fees;

/** A fee over the days it is set for, both included; one with no end goes on. */
final readonly class FeePeriod
{
    /** @param  numeric-string  $amount */
    public function __construct(
        public string $amount,
        public ?string $name,
        public string $from,
        public ?string $until,
    ) {}

    public function covers(string $day): bool
    {
        return $this->from <= $day && ($this->until === null || $day <= $this->until);
    }
}
