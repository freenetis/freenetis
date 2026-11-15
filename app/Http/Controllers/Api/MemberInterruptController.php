<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ListMemberInterruptsRequest;
use App\Http\Resources\MemberListingAbilities;
use App\Http\Resources\MembershipInterruptResource;
use App\Http\Resources\Table\TableField;
use App\Http\Resources\Table\TableFields;
use App\Models\Member;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\QueryBuilder;

/** The interruptions of one membership. */
final class MemberInterruptController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(
        ListMemberInterruptsRequest $request,
        Member $member,
        MemberListingAbilities $abilities,
    ): AnonymousResourceCollection {
        $fields = $this->fields();

        $interrupts = QueryBuilder::for($member->membershipInterrupts())
            ->allowedFilters(...$fields->filters())
            ->allowedSorts(...$fields->sorts())
            ->defaultSort('id')
            ->with('membersFee')
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->appends($request->query());

        return MembershipInterruptResource::collection($interrupts)->additional(['meta' => [
            'fields' => $fields->toMeta(),
            'abilities' => $abilities->interrupts($this->userOf($request), $member),
        ]]);
    }

    private function fields(): TableFields
    {
        return TableFields::of(
            TableField::make('id')->sortable(),
            TableField::make('from'),
            TableField::make('to'),
            TableField::make('comment')->searchable(),
            TableField::make('end_after_interrupt_end')->sortable(),
        );
    }
}
