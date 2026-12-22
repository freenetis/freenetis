<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Operators\Queries\OperatorsRead;
use App\Http\Tables\Members\MemberActions;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;

/** The base of a member's page with all it reads, answered to who opens it and to who saves the member. */
final readonly class MemberPage
{
    public function __construct(private Settings $settings, private OperatorsRead $operators) {}

    /** @param  array<string, mixed>  $meta */
    public function of(Member $member, User $reader, array $meta = []): MemberResource
    {
        $member->loadAddresses()->load([
            'operator',
            'mainUser',
            'user',
            'affiliations' => fn ($query) => $query->with([
                'memberType.translations',
                'runningInterrupts',
                'incomingMembershipTransfers.fromAffiliation.member:id,name',
                'outgoingMembershipTransfers.toAffiliation.member:id,name',
            ]),
        ]);

        $actions = MemberActions::for($reader, $member);

        return MemberResource::make($member)
            ->numbered($this->settings->bool('member_sequence_numbers_enabled'))
            ->among($this->operators->severalInATenant($member->tenant_id) ? $this->operators->all() : [])
            ->withActions($actions->names())
            ->additional(['meta' => [...$meta, 'actions' => $actions->meta()]]);
    }
}
