<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;

/** The account an affiliation is paid from; one it has already stays. */
final class OpenCreditAccount
{
    public function handle(Affiliation $affiliation, string $name): Account
    {
        return $affiliation->creditAccount()->first() ?? Account::query()->create([
            'operator_id' => $affiliation->operator_id,
            'affiliation_id' => $affiliation->id,
            'member_id' => $affiliation->member_id,
            'account_attribute_id' => AccountAttribute::CREDIT,
            'name' => $name,
            'balance' => 0,
        ]);
    }
}
