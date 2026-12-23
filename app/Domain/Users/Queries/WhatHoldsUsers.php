<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use Illuminate\Support\Facades\DB;

/**
 * What of the users the database would refuse to lose or would silently delete with them (docs/deleting.md), archived
 * records too. What is only theirs - contacts, keys, favourites, views, logins - goes with them.
 */
final class WhatHoldsUsers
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
        'files' => ['creator_id'],
        'file_categories' => ['creator_id'],
        'mail_messages' => ['from_id', 'to_id'],
        'sms_messages' => ['user_id'],
    ];

    /**
     * @param  array<int|string>  $users
     * @return list<string> the names of what holds them
     */
    public function of(array $users): array
    {
        $held = [];

        foreach (self::HELD as $table => $columns) {
            foreach ($users === [] ? [] : $columns as $column) {
                if (DB::table($table)->whereIn($column, $users)->exists()) {
                    $held[$table] = (string) __("activities.subjects.{$table}");
                }
            }
        }

        return array_values($held);
    }
}
