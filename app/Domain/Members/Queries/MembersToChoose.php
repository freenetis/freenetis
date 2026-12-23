<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Member;
use App\Support\Database\TextMatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** The members a choice offers, looked up by a part of the name or by the ID. */
final class MembersToChoose
{
    private const int OFFERED = 50;

    /** @return Collection<int, Member> */
    public function matching(string $search): Collection
    {
        $members = Member::query();

        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $members->where(static function (Builder $any) use ($word): void {
                TextMatch::like($any, 'members.name', $word);

                if (ctype_digit($word) && strlen($word) < 19) {
                    $any->orWhere('members.id', (int) $word);
                }
            });
        }

        return $members->orderBy('name')->orderBy('id')->limit(self::OFFERED)->get(['id', 'name', 'tenant_id']);
    }
}
