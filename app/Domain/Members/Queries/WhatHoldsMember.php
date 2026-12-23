<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Users\Queries\WhatHoldsUsers;
use App\Models\Account;
use App\Models\Member;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;

/** What a member cannot be deleted for good with: their money, and what others made with them (docs/deleting.md). */
final readonly class WhatHoldsMember
{
    /** @var list<string> tables with a `member_id`, each named by `activities.subjects` */
    private const array HELD = ['operators', 'invoices', 'bank_accounts', 'tickets', 'connection_requests'];

    public function __construct(private WhatHoldsUsers $users, private Tenancy $tenancy) {}

    /** @return list<string> the names of what holds the member; what another tenant has is not named */
    public function of(Member $member): array
    {
        $here = $this->holding($member->id);
        $elsewhere = $this->tenancy->everywhere(fn (): array => $this->holding($member->id));

        return array_values(array_unique([
            ...array_map(static fn (string $table): string => (string) __("activities.subjects.{$table}"), $here),
            ...array_diff($elsewhere, $here) === [] ? [] : [(string) __('users.messages.records_elsewhere')],
            ...$this->users->of(array_values(array_filter(User::withTrashed()->where('member_id', $member->id)->pluck('id')->all(), is_int(...)))),
        ]));
    }

    /** @return list<string> the tables with a row of the member */
    private function holding(int $member): array
    {
        $accounts = Account::query()->where('member_id', $member)->select('id');
        $transferred = DB::table('transfers')->where('member_id', $member)
            ->orWhereIn('origin_id', $accounts)->orWhereIn('destination_id', $accounts)->exists();

        return [
            ...array_values(array_filter(self::HELD, static fn (string $table): bool => DB::table($table)->where('member_id', $member)->exists())),
            ...$transferred ? ['transfers'] : [],
        ];
    }
}
