<?php

declare(strict_types=1);

namespace App\Domain\Fees\Actions;

use App\Domain\Fees\Deduction;
use App\Domain\Fees\FeeChange;
use App\Domain\Fees\FeeImpact;
use App\Models\Transfer;

/** A recalculation deletes deductions for good, so the audit log keeps what they were, beside the balance before and after. */
final readonly class LogRecalculation
{
    public function write(FeeImpact $impact): void
    {
        activity()
            ->performedOn($impact->account)
            ->event('updated')
            ->withChanges(['old' => ['balance' => $impact->before], 'attributes' => ['balance' => $impact->after]])
            ->withProperty('deductions', array_map($this->change(...), $impact->changes))
            ->log('updated');
    }

    /** @return array<string, mixed> */
    private function change(FeeChange $change): array
    {
        return [
            'type' => $change->kind->value,
            'removed' => array_map(static fn (Transfer $transfer): array => [
                ...$transfer->only(['id', 'destination_id', 'user_id', 'amount', 'text']),
                'day' => $transfer->datetime?->toDateString(),
            ], $change->removed),
            'added' => array_map(static fn (Deduction $deduction): array => [
                'destination_id' => $change->destination, 'amount' => $deduction->amount, 'text' => $deduction->text, 'day' => $deduction->day,
            ], $change->added),
        ];
    }
}
