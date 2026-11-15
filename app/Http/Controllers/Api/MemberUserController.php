<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ListMemberUsersRequest;
use App\Http\Resources\MemberListingAbilities;
use App\Http\Resources\Table\TableField;
use App\Http\Resources\Table\TableFields;
use App\Http\Resources\UserRowResource;
use App\Models\Member;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The users of one member.
 *
 * Its own endpoint rather than a part of the member's: the page asks for
 * the tab it is showing, and this listing pages, sorts and searches on its
 * own without the detail being fetched again.
 */
final class MemberUserController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(
        ListMemberUsersRequest $request,
        Member $member,
        MemberListingAbilities $abilities,
    ): AnonymousResourceCollection {
        $fields = $this->fields();

        $users = QueryBuilder::for($member->users())
            ->allowedFilters(...$fields->filters())
            ->allowedSorts(...$fields->sorts())
            ->defaultSort('surname', 'id')
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->appends($request->query());

        return UserRowResource::collection($users)->additional(['meta' => [
            'fields' => $fields->toMeta(),
            'abilities' => $abilities->users($this->userOf($request), $member),
        ]]);
    }

    /**
     * What this listing offers. The application password and the user's
     * comment are not here: they belong to the member's own page, where
     * the right to them is asked with the member.
     */
    private function fields(): TableFields
    {
        return TableFields::of(
            TableField::make('id')->sortable(),
            TableField::make('name')->sortable()->searchable(),
            TableField::make('middle_name')->searchable(),
            TableField::make('surname')->sortable()->searchable(),
            TableField::make('login')->sortable()->searchable(),
            TableField::make('type')->sortable(),
        );
    }
}
