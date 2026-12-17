<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\Account;

/** The legacy app takes whichever account the query returns first; here the lowest id, so the query plan cannot change it. */
final class FirstMemberAccount
{
    public function of(?int $memberId): ?int
    {
        if ($memberId === null) {
            return null;
        }

        $id = Account::query()->where('member_id', $memberId)->orderBy('id')->value('id');

        return is_int($id) ? $id : null;
    }
}
