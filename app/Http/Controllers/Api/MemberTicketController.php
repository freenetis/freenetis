<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ListMemberTicketsRequest;
use App\Http\Resources\MemberListingAbilities;
use App\Http\Resources\Table\TableField;
use App\Http\Resources\Table\TableFields;
use App\Http\Resources\TicketResource;
use App\Models\Member;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The tickets of a member, newest first.
 *
 * The old version shows the five newest with a button to the rest, because
 * its listing could not page. This one pages, so the page asks for as many
 * as it means to show.
 */
final class MemberTicketController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(
        ListMemberTicketsRequest $request,
        Member $member,
        MemberListingAbilities $abilities,
    ): AnonymousResourceCollection {
        $fields = $this->fields();

        $tickets = QueryBuilder::for($member->tickets())
            ->allowedFilters(...$fields->filters())
            ->allowedSorts(...$fields->sorts())
            ->defaultSort('-create_date', '-id')
            ->with('ticketType.translations')
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->appends($request->query());

        return TicketResource::collection($tickets)->additional(['meta' => [
            'fields' => $fields->toMeta(),
            'abilities' => $abilities->tickets($this->userOf($request)),
        ]]);
    }

    private function fields(): TableFields
    {
        return TableFields::of(
            TableField::make('id')->sortable(),
            TableField::make('state')->sortable(),
            TableField::make('type')->sortable(),
            TableField::make('type_name'),
            TableField::make('title')->sortable()->searchable(),
            TableField::make('comment')->searchable(),
            TableField::make('create_date')->sortable(),
            TableField::make('priority')->sortable(),
        );
    }
}
