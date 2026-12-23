<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Transfer;

/** What a change of an affiliation does to the money on its credit account. */
final readonly class FeeImpact
{
    /**
     * @param  non-empty-list<FeeChange>  $changes
     * @param  numeric-string  $before
     * @param  numeric-string  $after
     */
    public function __construct(
        public Affiliation $affiliation,
        public Account $account,
        public array $changes,
        public string $before,
        public string $after,
    ) {}

    /** @return list<int> the accounts whose balance it changes */
    public function accounts(): array
    {
        $accounts = [$this->account->id];

        foreach ($this->changes as $change) {
            $accounts = [
                ...$accounts,
                ...$change->added === [] ? [] : [$change->destination],
                ...array_filter(array_map(static fn (Transfer $transfer): ?int => $transfer->destination_id, $change->removed)),
            ];
        }

        return array_values(array_unique($accounts));
    }

    /**
     * Says the same for the same impact and another for any other, so what was agreed to is what is written. The account
     * may be opened in the same write, so it is named by whose it is.
     *
     * @param  list<self>  $impacts
     */
    public static function fingerprint(array $impacts): string
    {
        return substr(hash('sha256', json_encode(array_map(static fn (self $impact): array => [
            $impact->affiliation->member_id,
            $impact->affiliation->operator_id,
            $impact->before,
            $impact->after,
            array_map(static fn (FeeChange $change): array => [
                $change->kind->value,
                $change->destination,
                array_map(static fn (Transfer $transfer): int => $transfer->id, $change->removed),
                array_map(static fn (Deduction $deduction): array => [$deduction->day, $deduction->amount], $change->added),
            ], $impact->changes),
        ], $impacts), JSON_THROW_ON_ERROR)), 0, 32);
    }
}
