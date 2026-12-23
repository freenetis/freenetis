<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Models\Account;
use App\Models\Transfer;

/** The balance of an account follows from its transfers. */
final class Balances
{
    /** @return numeric-string what came to the account less what left it */
    public function of(int $account): string
    {
        return bcsub(
            $this->money(Transfer::query()->where('destination_id', $account)->sum('amount')),
            $this->money(Transfer::query()->where('origin_id', $account)->sum('amount')),
            2,
        );
    }

    /**
     * Stored in the order of the ids, which every writer locks them in.
     *
     * @param  array<int>  $accounts
     */
    public function store(array $accounts): void
    {
        foreach (Account::query()->whereKey(array_unique($accounts))->orderBy('id')->lockForUpdate()->get() as $account) {
            $account->update(['balance' => $this->of($account->id)]);
        }
    }

    /** @return numeric-string */
    public function money(mixed $amount): string
    {
        return bcadd(is_numeric($amount) ? (string) $amount : '0', '0', 2);
    }
}
