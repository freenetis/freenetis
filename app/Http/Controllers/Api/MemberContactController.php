<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ListMemberContactsRequest;
use App\Http\Resources\ContactResource;
use App\Http\Resources\MemberListingAbilities;
use App\Http\Resources\Table\TableField;
use App\Http\Resources\Table\TableFields;
use App\Models\Contact;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The contacts of a member, which are the contacts of their main user.
 *
 * A member with no main user has no contacts rather than an error: the
 * page shows an empty tab, as the old version does.
 */
final class MemberContactController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(
        ListMemberContactsRequest $request,
        Member $member,
        MemberListingAbilities $abilities,
    ): AnonymousResourceCollection {
        $fields = $this->fields();

        $contacts = QueryBuilder::for($this->of($member))
            ->allowedFilters(...$fields->filters())
            ->allowedSorts(...$fields->sorts())
            // The kind first, then the value as it is stored — the prefix
            // of a number is not part of what it sorts by.
            ->defaultSort('type', 'value')
            ->with(['contactType.translations', 'countries'])
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->appends($request->query());

        return ContactResource::collection($contacts)->additional(['meta' => [
            'fields' => $fields->toMeta(),
            'abilities' => $abilities->contacts($this->userOf($request)),
        ]]);
    }

    /**
     * The contacts of the member's main user, asked through the relation
     * so that the note each user wrote beside a contact — which lives on
     * the pivot — comes with them. A member with no main user has no
     * contacts rather than an error.
     *
     * @return BelongsToMany<Contact, User>|Builder<Contact>
     */
    private function of(Member $member): BelongsToMany|Builder
    {
        $owner = $member->mainUser()->first();

        return $owner instanceof User ? $owner->contacts() : Contact::query()->whereKey([]);
    }

    private function fields(): TableFields
    {
        return TableFields::of(
            TableField::make('id')->sortable(),
            TableField::make('type')->sortable(),
            TableField::make('type_name'),
            TableField::make('value')->sortable()->searchable(),
            TableField::make('country_code'),
            TableField::make('verify'),
            TableField::make('comment'),
        );
    }
}
