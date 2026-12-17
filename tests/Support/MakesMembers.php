<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;

/**
 * Members in the states the rules about them tell apart.
 *
 * The association is the member with id 1, and a sequence is not rolled
 * back with a test's transaction, so which member gets that id depends on
 * what ran before; these helpers make it certain either way.
 */
trait MakesMembers
{
    /** @param  array<string, mixed>  $attributes */
    protected function member(array $attributes = []): Member
    {
        $member = Member::factory()->createOne($attributes);

        return $member->id === Member::ASSOCIATION ? Member::factory()->createOne($attributes) : $member;
    }

    protected function association(): Member
    {
        // The sequence is moved past the id first, so a member made later cannot collide with it.
        Member::factory()->createOne();

        return Member::query()->find(Member::ASSOCIATION)
            ?? Member::factory()->createOne(['id' => Member::ASSOCIATION]);
    }

    protected function creditAccountOf(Member $member, string $balance = '0.00'): Account
    {
        $credit = AccountAttribute::query()->find(AccountAttribute::CREDIT)
            ?? AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        return Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => $credit->id,
            'balance' => $balance,
        ]);
    }

    /** An interrupt that runs today. */
    protected function interrupt(Member $member, bool $endsMembership = false): MembershipInterrupt
    {
        return MembershipInterrupt::factory()->createOne([
            'member_id' => $member->id,
            'members_fee_id' => MembersFee::factory()->createOne([
                'member_id' => $member->id,
                'fee_id' => Fee::factory()->createOne()->id,
                'activation_date' => now()->subMonth()->toDateString(),
                'deactivation_date' => now()->addMonth()->toDateString(),
            ])->id,
            'end_after_interrupt_end' => $endsMembership,
        ]);
    }
}
