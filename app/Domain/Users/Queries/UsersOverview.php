<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * A derived table named `users`: the grid qualifies its columns with the model's table, and `member_name`
 * or `email` are not columns of `users`. Contacts are aggregated per type so a filter sees every e-mail,
 * where the legacy `GROUP BY u.id` kept a random one. A user without a contact has `NULL`: legacy wrote
 * `IFNULL(email.value, '')` so that "does not contain" and "is empty" find him, which is the filter operators' job here.
 */
final class UsersOverview
{
    /** @var array<string, int> listing column => the contact type that fills it */
    private const array CONTACT_TYPES = [
        'email' => Contact::EMAIL,
        'phone' => Contact::PHONE,
        'jabber' => Contact::JABBER,
        'icq' => Contact::ICQ,
    ];

    /** @return Builder<User> */
    public function query(): Builder
    {
        return User::query()->fromSub($this->flattened(), 'users');
    }

    private function flattened(): QueryBuilder
    {
        return DB::table('users')
            ->leftJoin('members', 'members.id', '=', 'users.member_id')
            ->leftJoinSub($this->contactsOfUser(), 'reached', 'reached.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.member_id',
                'users.name',
                'users.surname',
                'users.login',
                'users.type',
                'users.birthday',
                'users.deleted_at',
            ])
            ->selectRaw('members.name AS member_name')
            ->selectRaw('reached.email, reached.phone, reached.jabber, reached.icq');
    }

    /**
     * One grouping instead of the legacy four joins on `contacts`, which multiplied the rows.
     * `citext` is cast because `string_agg` does not take it; the order by value keeps the result off the query plan.
     */
    private function contactsOfUser(): QueryBuilder
    {
        $aggregates = [];

        foreach (self::CONTACT_TYPES as $column => $type) {
            $aggregates[] = sprintf(
                "string_agg(DISTINCT contacts.value::text, ', ' ORDER BY contacts.value::text) "
                .'FILTER (WHERE contacts.type = %d) AS %s',
                $type,
                $column,
            );
        }

        return DB::table('users_contacts')
            ->join('contacts', 'contacts.id', '=', 'users_contacts.contact_id')
            ->select('users_contacts.user_id')
            ->selectRaw(implode(', ', $aggregates))
            ->groupBy('users_contacts.user_id');
    }
}
