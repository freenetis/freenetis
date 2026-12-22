<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Models\Enums\TransferKind;
use App\Models\Transfer;

/** Which deductions of one kind go and which come; those that stand are in neither. */
final readonly class FeeChange
{
    /**
     * @param  list<Transfer>  $removed
     * @param  list<Deduction>  $added
     * @param  int  $destination  the account the added ones go to
     */
    public function __construct(
        public TransferKind $kind,
        public array $removed,
        public array $added,
        public int $destination,
    ) {}

    /** @return numeric-string */
    public function removedAmount(): string
    {
        return array_reduce($this->removed, static fn (string $sum, Transfer $transfer): string => bcadd($sum, (string) $transfer->amount, 2), '0.00');
    }

    /** @return numeric-string */
    public function addedAmount(): string
    {
        return array_reduce($this->added, static fn (string $sum, Deduction $deduction): string => bcadd($sum, $deduction->amount, 2), '0.00');
    }
}
