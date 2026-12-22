<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/** The parts the members' and the applicants' listings read the same way. */
final class MemberParts
{
    public function address(QueryBuilder $query): void
    {
        $query->leftJoin('address_points', 'address_points.id', '=', 'members.address_point_id')
            ->leftJoin('streets', 'streets.id', '=', 'address_points.street_id')
            ->leftJoin('towns', 'towns.id', '=', 'address_points.town_id')
            ->addSelect([
                'streets.street',
                'address_points.street_number',
                'towns.town',
                'towns.quarter',
            ]);
    }

    /** The names of everyone the member is affiliated with, the oldest operator first. */
    public function operatorsOfMember(): QueryBuilder
    {
        return DB::table('affiliations')
            ->join('operators', 'operators.id', '=', 'affiliations.operator_id')
            ->join('members as subjects', 'subjects.id', '=', 'operators.member_id')
            ->select('affiliations.member_id')
            ->selectRaw("string_agg(subjects.name, ', ' ORDER BY operators.id) AS operator")
            ->groupBy('affiliations.member_id');
    }

    public function symbolsOfAccount(): QueryBuilder
    {
        return DB::table('variable_symbols')
            ->select('variable_symbols.account_id')
            ->selectRaw(
                "string_agg(DISTINCT variable_symbols.variable_symbol, ', '"
                .' ORDER BY variable_symbols.variable_symbol) AS variable_symbol'
            )
            ->groupBy('variable_symbols.account_id');
    }

    /**
     * `||`, not `concat()`: a comment by an author without a surname vanishes, as MySQL's `CONCAT()` did in the legacy app.
     *
     * @param  literal-string  $separator
     */
    public function commentsOfThread(string $separator): QueryBuilder
    {
        return DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->select('comments.comments_thread_id')
            ->selectRaw(
                "string_agg(users.surname || ' ' || users.name || ' ('"
                ." || to_char(comments.datetime, 'YYYY-MM-DD') || '):' || chr(10) || comments.text, "
                .$separator
                .' ORDER BY comments.datetime DESC) AS a_comment'
            )
            ->groupBy('comments.comments_thread_id');
    }
}
