<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\CreateMember;
use App\Domain\Members\Actions\UpdateMember;
use App\Domain\Members\Queries\MembersOverview;
use App\Domain\Members\Queries\NewMembers;
use App\Http\Controllers\Controller;
use App\Http\Forms\Addresses\AddressFields;
use App\Http\Forms\Members\AffiliationFields;
use App\Http\Forms\Members\MemberForm;
use App\Http\Forms\Members\NewMemberForm;
use App\Http\Requests\Members\StoreMemberRequest;
use App\Http\Requests\Members\UpdateMemberRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\MemberPage;
use App\Http\Resources\MemberResource;
use App\Http\Tables\Members\MemberTable;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;
use LogicException;

/**
 * The listing of every member and the base of a member's page; the other parts of the page have controllers of
 * their own. The listing leaves out the "Delete member" action: its legacy condition
 * `is_former_for_more_than_limit_years` calls `test::object_has_attributes()` with two strings instead of an array
 * and is always false, so legacy never renders it.
 */
final class MemberController extends Controller
{
    public function index(Request $request, MembersOverview $members, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberTable::for($user);

        return $table->answer($table->rows($members->query(App::getLocale()), $request));
    }

    public function show(Member $member, MemberPage $page, #[CurrentUser] User $user): MemberResource
    {
        return $page->of($member, $user);
    }

    public function create(Request $request, NewMembers $members): FormResource
    {
        return FormResource::make(NewMemberForm::for($members->draft($request->query('operator') === null ? null : $request->integer('operator'))));
    }

    /** The one-time password is in this answer only, which nobody may keep. */
    public function store(StoreMemberRequest $request, CreateMember $create, #[CurrentUser] User $user): JsonResponse
    {
        $values = $request->values();
        $created = $create->handle(
            $values,
            AddressFields::read($values) ?? throw new LogicException('The form asks for an address.'),
            AddressFields::read($values, MemberForm::DOMICILE),
            $request->draft()->affiliations->first(),
            $user,
        );

        return new JsonResponse([
            'data' => ['id' => $created->member->id],
            'meta' => [
                'message' => __('members.messages.added'),
                ...$created->hasRole ? [] : ['warnings' => [__('members.messages.without_role')]],
                ...$created->oneTimePassword === null ? [] : ['one_time_password' => $created->oneTimePassword],
            ],
        ], 201, ['Cache-Control' => 'no-store']);
    }

    public function edit(Member $member): FormResource
    {
        return FormResource::make(MemberForm::for($member->loadAddresses()));
    }

    public function update(UpdateMemberRequest $request, Member $member, UpdateMember $update, MemberPage $page, #[CurrentUser] User $user): MemberResource
    {
        $values = $request->values();
        $update->handle(
            $member,
            $values,
            AddressFields::read($values),
            AddressFields::read($values, MemberForm::DOMICILE),
            AffiliationFields::read($values),
            $request->header('X-Confirm'),
            $user->id,
        );

        return $page->of($member->refresh(), $user, ['message' => __('members.messages.saved')]);
    }
}
