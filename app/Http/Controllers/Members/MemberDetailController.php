<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Http\Tables\Members\MemberActions;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Container\Attributes\CurrentUser;

/** It stands beside the old `MemberController` until that one leaves with the old listing layer. */
final class MemberDetailController extends Controller
{
    public function show(Member $member, #[CurrentUser] User $user, Settings $settings): MemberResource
    {
        $member->load([
            'memberType.translations',
            'mainUser',
            'user',
            'addressPoint' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'domicile' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'runningInterrupts',
            'incomingMembershipTransfers.fromMember',
            'outgoingMembershipTransfers.toMember',
        ]);

        $actions = MemberActions::for($user, $member);

        return MemberResource::make($member)
            ->numbered($settings->bool('member_sequence_numbers_enabled'))
            ->withActions($actions->names())
            ->additional(['meta' => ['actions' => $actions->meta()]]);
    }
}
