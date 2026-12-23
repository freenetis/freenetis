<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Activity\Queries\LastChange;
use App\Domain\Contacts\Queries\MainContacts;
use App\Domain\Operators\Queries\OperatorsRead;
use App\Http\Tables\Members\AffiliationActions;
use App\Http\Tables\Members\MainUserActions;
use App\Http\Tables\Members\MemberActions;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;

/** The base of a member's page with all it reads, answered to who opens it and to who saves the member. */
final readonly class MemberPage
{
    public function __construct(
        private Settings $settings,
        private OperatorsRead $operators,
        private MainContacts $contacts,
        private LastChange $changes,
    ) {}

    /** @param  array<string, mixed>  $meta */
    public function of(Member $member, User $reader, array $meta = []): MemberResource
    {
        $member->loadAddresses()->load([
            'operator',
            ...$member->trashed() ? ['archival.causer'] : [],
            'mainUser' => static fn ($user) => $member->trashed() ? $user->withTrashed() : $user,
            'user',
            'affiliations' => fn ($query) => $query->with([
                'memberType.translations',
                'runningInterrupts',
                'incomingMembershipTransfers.fromAffiliation.member:id,name',
                'outgoingMembershipTransfers.toAffiliation.member:id,name',
            ]),
        ]);

        $actions = MemberActions::for($reader, $member);
        $ofMainUser = $member->mainUser instanceof User ? MainUserActions::for($reader, $member->mainUser) : null;
        [$names, $offered] = $this->actionsOfAffiliations($member, $reader);

        return MemberResource::make($member)
            ->numbered($this->settings->bool('member_sequence_numbers_enabled'))
            ->among($this->operators->severalInATenant($member->tenant_id) ? $this->operators->all() : [])
            ->reachedBy($this->contacts->of($member))
            ->lastChangedAt($this->changes->of($member, ...$member->affiliations))
            ->withActions($actions->names())
            ->withMainUserActions($ofMainUser?->names() ?? [])
            ->withAffiliationActions($names)
            ->additional(['meta' => [
                ...$meta,
                'actions' => $actions->meta(),
                'affiliation_actions' => $offered,
                'main_user_actions' => $ofMainUser?->meta() ?? [],
            ]]);
    }

    /** @return array{array<int, list<string>>, list<array<string, mixed>>} the names by the affiliation, and each action once */
    private function actionsOfAffiliations(Member $member, User $reader): array
    {
        $names = [];
        $offered = [];

        foreach ($member->trashed() ? [] : $member->affiliations as $affiliation) {
            $actions = AffiliationActions::for($reader, $affiliation->setRelation('member', $member));
            $names[$affiliation->id] = $actions->names();
            $offered += array_column($actions->meta(), null, 'name');
        }

        return [$names, array_values($offered)];
    }
}
