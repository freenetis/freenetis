<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Affiliation;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * One row for each application: whoever applies to two operators is approved by each of them on their own.
 *
 * The narrowing to applicants sits inside the derived table, so no filter or saved view can widen it.
 * The account joins of the legacy `Member_Model::get_registered_applicants` are left out: its grid has no column for them.
 */
final readonly class ApplicantsOverview
{
    public function __construct(private MemberParts $parts) {}

    /** @return Builder<Member> */
    public function query(): Builder
    {
        return Member::query()
            ->fromSub($this->flattened(), 'members')
            ->withCasts(['applicant_registration_datetime' => 'datetime']);
    }

    /** @return list<string> the names of the towns applicants live in */
    public function towns(): array
    {
        /** @var list<string> $names */
        $names = DB::table('towns')
            ->whereIn('id', DB::table('address_points')
                ->whereIn('id', Member::query()
                    ->whereRelation('affiliations', 'type', Affiliation::APPLICANT)
                    ->select('address_point_id'))
                ->select('town_id'))
            ->distinct()
            ->orderBy('town')
            ->pluck('town')
            ->all();

        return $names;
    }

    private function flattened(): QueryBuilder
    {
        $query = DB::table('members')
            ->join('affiliations', 'affiliations.member_id', '=', 'members.id')
            ->join('operators', 'operators.id', '=', 'affiliations.operator_id')
            ->join('members as subjects', 'subjects.id', '=', 'operators.member_id')
            ->where('affiliations.type', Affiliation::APPLICANT)
            ->select($this->ownColumns())
            ->selectRaw('subjects.name AS operator');

        $this->parts->address($query);

        return $query;
    }

    /** @return list<string> */
    private function ownColumns(): array
    {
        return [
            ...array_map(static fn (string $column): string => 'members.'.$column, [
                'id', 'name', 'comment', 'deleted_at', 'tenant_id',
            ]),
            'affiliations.id AS affiliation_id',
            ...array_map(static fn (string $column): string => 'affiliations.'.$column, [
                'operator_id', 'registration', 'type', 'applicant_registration_datetime',
                'applicant_connected_from', 'entrance_date', 'leaving_date',
            ]),
        ];
    }
}
