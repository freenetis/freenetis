<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ShowMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;

/**
 * Members.
 *
 * The listings that hang off a member — its users, contacts, tickets,
 * interrupts and addresses — are endpoints of their own, so they are not
 * here and they do not travel inside this answer. A page that shows a tab
 * asks for that tab.
 */
final class MemberController extends Controller
{
    /**
     * The request authorizes; the controller says which relations the page
     * needs and hands the model to the resource. Everything loaded here is
     * loaded once, in one place, which is what keeps the resource from
     * reaching for a query of its own.
     */
    public function show(ShowMemberRequest $request, Member $member): MemberResource
    {
        return MemberResource::make($member->load([
            'memberType.translations',
            'mainUser',
            'user',
            'addressPoint' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'domicile' => fn ($query) => $query->withCoordinates()->with(['street', 'town', 'country']),
            'runningInterrupts',
            'creditAccount' => fn ($query) => $query
                ->with('variableSymbols')
                ->withSum('entranceFeeTransfers as entrance_fee_paid', 'amount'),
            'incomingMembershipTransfers.fromMember',
            'outgoingMembershipTransfers.toMember',
        ]));
    }
}
