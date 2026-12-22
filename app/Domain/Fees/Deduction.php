<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Models\Enums\TransferKind;

/** What is to be deducted from a credit account on one day (`2026-03-15`). */
final readonly class Deduction
{
    /** @param  numeric-string  $amount  with two decimal places */
    public function __construct(
        public TransferKind $kind,
        public string $day,
        public string $amount,
        public string $text,
    ) {}
}
