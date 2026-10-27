<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\Account;

/**
 * Účet člena, na který vede „Můj účet" v menu. Stará verze bere první,
 * který dotaz vrátí (`Preprocessor_Model::get_first_member_account_id`);
 * tady první podle `id`, aby výsledek nezávisel na plánu dotazu.
 */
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
