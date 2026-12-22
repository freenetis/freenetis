<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\MembersOverview;
use App\Domain\Operators\Queries\OperatorsRead;
use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Http\Tables\Members\MemberActions;
use App\Http\Tables\Members\MemberTable;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;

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

    public function show(Member $member, #[CurrentUser] User $user, Settings $settings, OperatorsRead $operators): MemberResource
    {
        $member->load([
            'operator',
            'mainUser',
            'user',
            'addressPoint' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'domicile' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'affiliations' => fn ($query) => $query->with([
                'memberType.translations',
                'runningInterrupts',
                'incomingMembershipTransfers.fromAffiliation.member:id,name',
                'outgoingMembershipTransfers.toAffiliation.member:id,name',
            ]),
        ]);

        $actions = MemberActions::for($user, $member);

        return MemberResource::make($member)
            ->numbered($settings->bool('member_sequence_numbers_enabled'))
            ->among($operators->severalInATenant($member->tenant_id) ? $operators->all() : [])
            ->withActions($actions->names())
            ->additional(['meta' => ['actions' => $actions->meta()]]);
    }
}
