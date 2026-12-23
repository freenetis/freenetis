<?php

declare(strict_types=1);

namespace App\Domain\Fees\Actions;

use App\Domain\Fees\FeeImpact;
use App\Exceptions\FeesWouldChange;

/** Writes what a change does to the deductions once the reader has agreed to it. Runs in the transaction of its caller. */
final readonly class AgreeOnFees
{
    public function __construct(private RecalculateFees $fees) {}

    /**
     * @param  list<FeeImpact|null>  $impacts
     * @param  string|null  $agreed  the fingerprint of the impact on the money the reader agreed to
     *
     * @throws FeesWouldChange when the money moves otherwise than agreed
     */
    public function handle(array $impacts, ?string $agreed, ?int $author): void
    {
        $impacts = array_values(array_filter($impacts));

        if ($impacts === []) {
            return;
        }

        if ($agreed !== FeeImpact::fingerprint($impacts)) {
            throw new FeesWouldChange($impacts);
        }

        $this->fees->write($impacts, $author);
    }
}
