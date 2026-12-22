<?php

declare(strict_types=1);

namespace App\Domain\Fees;

/** The regular fee of one affiliation: its own on the days it has one, on the others that of its operator. */
final readonly class RegularFees
{
    /**
     * @param  list<FeePeriod>  $own  the one that wins first
     * @param  list<FeePeriod>  $default  the one that wins first
     */
    public function __construct(private array $own, private array $default) {}

    /** The own fee says its name, the operator's does not. */
    public function on(string $day): ?FeePeriod
    {
        $covers = static fn (FeePeriod $period): bool => $period->covers($day);
        $default = array_find($this->default, $covers);

        return array_find($this->own, $covers)
            ?? ($default === null ? null : new FeePeriod($default->amount, null, $default->from, $default->until));
    }
}
