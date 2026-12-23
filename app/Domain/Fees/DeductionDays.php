<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use Carbon\CarbonImmutable;

/** The day of each month fees are deducted on (`deduct_day`), the last one of a month that is shorter. */
final readonly class DeductionDays
{
    public function __construct(private int $day) {}

    /** The first deduction of who entered on the day; entering on the day of a deduction waits for the next one. */
    public function firstFor(CarbonImmutable $entered): CarbonImmutable
    {
        $day = $this->in($entered);

        return $entered->startOfDay()->lessThan($day) ? $day : $this->after($entered);
    }

    public function after(CarbonImmutable $day): CarbonImmutable
    {
        return $this->in($day->startOfMonth()->addMonth());
    }

    /** The day in the month of another. */
    public function in(CarbonImmutable $month): CarbonImmutable
    {
        return $month->startOfMonth()->addDays(max(1, min($this->day, $month->daysInMonth)) - 1);
    }
}
