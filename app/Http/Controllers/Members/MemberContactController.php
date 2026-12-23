<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberContactTable;
use App\Models\Contact;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The contacts of a member, which are those of their main user.
 */
final class MemberContactController extends Controller
{
    public function index(Request $request, Member $member, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberContactTable::for($user, $member);

        return $table->answer($table->rows(
            $this->contactsOf($member)->with(['contactType.translations', 'countries']),
            $request,
        ));
    }

    /**
     * A member without a main user has an empty listing, not an error.
     *
     * @return BelongsToMany<Contact, User>|Builder<Contact>
     */
    private function contactsOf(Member $member): BelongsToMany|Builder
    {
        $owner = $member->mainUser()->when($member->trashed(), static fn ($user) => $user->withTrashed())->first();

        return $owner instanceof User ? $owner->contacts() : Contact::query()->whereKey([]);
    }
}
