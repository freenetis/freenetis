<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ShowMemberRequest;
use App\Http\Resources\MemberAbilities;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;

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
    public function show(
        ShowMemberRequest $request,
        Member $member,
        Modules $modules,
        MemberAbilities $abilities,
        Settings $settings,
    ): MemberResource {
        $this->loadPage($member, $modules);

        $reader = $this->userOf($request);
        $owner = $member->mainUser;

        return MemberResource::make($member)->withAbilities(
            $abilities->of($reader, $member),
            $abilities->sectionsFor($reader),
            $owner instanceof User ? $abilities->forUser($reader, $member, $owner) : [],
            $settings->bool('member_sequence_numbers_enabled'),
        );
    }

    /** Everything the page shows, asked for in one place and in one go. */
    private function loadPage(Member $member, Modules $modules): void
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

        // The association is not a member who pays, and with the finance
        // module off nobody has an account to show — the old version looks
        // one up in neither case (`members.php:1680`). Not loaded means
        // absent from the answer, which is the page's cue.
        if (! $modules->enabled(Module::Finance) || $member->id === Member::ASSOCIATION) {
            return;
        }

        $member->load(['creditAccount' => fn ($query) => $query
            ->with([
                'variableSymbols',
                'commentsThread.comments' => fn ($comments) => $comments
                    ->with('user')
                    ->latest('datetime')
                    ->latest('id'),
            ])
            ->withSum('entranceFeeTransfers as entrance_fee_paid', 'amount')]);
    }
}
