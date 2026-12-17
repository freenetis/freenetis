<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The narrowing to applicants sits inside the derived table, so no filter or saved view can widen it.
 * The account joins of the legacy `Member_Model::get_registered_applicants` are left out: its grid has no column for them.
 */
final readonly class ApplicantsOverview
{
    public function __construct(private MemberParts $parts) {}

    /** @return Builder<Member> */
    public function query(): Builder
    {
        return Member::query()->fromSub($this->flattened(), 'members');
    }

    private function flattened(): QueryBuilder
    {
        $query = DB::table('members')
            ->where('members.type', Member::APPLICANT)
            ->select($this->ownColumns());

        $this->parts->address($query);

        return $query;
    }

    /** @return list<string> */
    private function ownColumns(): array
    {
        return array_map(static fn (string $column): string => 'members.'.$column, [
            'id', 'name', 'registration', 'type', 'comment',
            'applicant_registration_datetime', 'applicant_connected_from',
            'entrance_date', 'leaving_date', 'deleted_at',
        ]);
    }
}
