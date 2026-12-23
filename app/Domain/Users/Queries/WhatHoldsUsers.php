<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;

/**
 * What of the users the database would refuse to lose or would silently delete with them (docs/deleting.md), archived
 * records too and those of other tenants, which are not named. What is only theirs - contacts, keys, favourites, views,
 * logins - goes with them.
 */
final readonly class WhatHoldsUsers
{
    /** @var array<string, list<string>> the table, which also names it (`activities.subjects`) => the columns of the user */
    private const array HELD = [
        'devices' => ['user_id'],
        'device_admins' => ['user_id'],
        'device_engineers' => ['user_id'],
        'jobs' => ['user_id'],
        'job_reports' => ['user_id'],
        'requests' => ['user_id'],
        'comments' => ['user_id'],
        'votes' => ['user_id'],
        'tickets' => ['user_id'],
        'tickets_reminders' => ['user_id'],
        'keys' => ['user_id'],
        'key_borrowings' => ['user_id'],
        'api_accounts' => ['user_id'],
        'api_account_logs' => ['responsible_user_id'],
        'clouds_users' => ['user_id'],
        'files' => ['creator_id'],
        'file_categories' => ['creator_id'],
        'mail_messages' => ['from_id', 'to_id'],
        'sms_messages' => ['user_id'],
    ];

    public function __construct(private Tenancy $tenancy) {}

    /**
     * @param  array<int|string>  $users
     * @param  list<string>|null  $tables  only these of them
     * @return list<string> the names of what holds them
     */
    public function of(array $users, ?array $tables = null): array
    {
        $asked = $tables === null ? self::HELD : array_intersect_key(self::HELD, array_flip($tables));
        $here = $this->holding($asked, $users);
        $elsewhere = $this->tenancy->everywhere(fn (): array => $this->holding(array_diff_key($asked, array_flip($here)), $users));

        return [
            ...array_map(static fn (string $table): string => (string) __("activities.subjects.{$table}"), $here),
            ...$elsewhere === [] ? [] : [(string) __('users.messages.records_elsewhere')],
        ];
    }

    /**
     * @param  array<string, list<string>>  $tables
     * @param  array<int|string>  $users
     * @return list<string> the tables with a row of theirs
     */
    private function holding(array $tables, array $users): array
    {
        return $users === [] ? [] : array_keys(array_filter($tables, static fn (array $columns, string $table): bool => array_any(
            $columns,
            static fn (string $column): bool => DB::table($table)->whereIn($column, $users)->exists(),
        ), ARRAY_FILTER_USE_BOTH));
    }
}
