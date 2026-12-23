<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Users\Queries\WhatHoldsUsers;
use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** What a member cannot be deleted for good with: their money, and what others made with them (docs/deleting.md). */
final readonly class WhatHoldsMember
{
    /** @var list<string> tables with a `member_id`, each named by `activities.subjects` */
    private const array HELD = ['operators', 'invoices', 'bank_accounts', 'tickets', 'connection_requests', 'transfers'];

    public function __construct(private WhatHoldsUsers $users) {}

    /** @return list<string> the names of what holds the member */
    public function of(Member $member): array
    {
        $held = array_values(array_filter(self::HELD, static fn (string $table): bool => DB::table($table)->where('member_id', $member->id)->exists()));
        $accounts = Account::query()->where('member_id', $member->id)->select('id');

        if (! in_array('transfers', $held, true)
            && DB::table('transfers')->whereIn('origin_id', $accounts)->orWhereIn('destination_id', $accounts)->exists()) {
            $held[] = 'transfers';
        }

        return array_values(array_unique([
            ...array_map(static fn (string $table): string => (string) __("activities.subjects.{$table}"), $held),
            ...$this->users->of(array_values(array_filter(User::withTrashed()->where('member_id', $member->id)->pluck('id')->all(), is_int(...)))),
        ]));
    }
}
