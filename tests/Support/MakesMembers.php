<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\Operator;
use Database\Factories\Support\AnyOperator;

/**
 * Members in the states the rules about them tell apart, affiliated with the association unless another operator
 * is named.
 */
trait MakesMembers
{
    /**
     * What belongs to the membership goes to the affiliation, the rest to the member.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function member(array $attributes = [], ?Operator $of = null): Member
    {
        $own = array_flip([...new Member()->getFillable(), 'id', 'tenant_id', 'deleted_at']);
        $member = Member::factory()->createOne(array_intersect_key($attributes, $own));
        $this->affiliate($member, array_diff_key($attributes, $own), $of);

        return $member;
    }

    /** @param  array<string, mixed>  $attributes */
    protected function affiliate(Member $member, array $attributes = [], ?Operator $of = null): Affiliation
    {
        return Affiliation::factory()->createOne([
            'member_id' => $member->id,
            'operator_id' => $of->id ?? AnyOperator::id(),
            ...$attributes,
        ]);
    }

    protected function affiliationOf(Member $member): Affiliation
    {
        return $member->affiliations()->orderBy('operator_id')->firstOrFail();
    }

    /** The subject that is the operator everyone is affiliated with. */
    protected function association(): Member
    {
        return Member::query()->whereHas('operator', static fn ($operator) => $operator->whereKey(AnyOperator::id()))->firstOrFail();
    }

    protected function creditAccountOf(Member|Affiliation $holder, string $balance = '0.00'): Account
    {
        $credit = AccountAttribute::query()->find(AccountAttribute::CREDIT)
            ?? AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);
        $affiliation = $holder instanceof Affiliation ? $holder : $this->affiliationOf($holder);

        return Account::factory()->createOne([
            'member_id' => $affiliation->member_id,
            'affiliation_id' => $affiliation->id,
            'account_attribute_id' => $credit->id,
            'balance' => $balance,
        ]);
    }

    /** An interrupt that runs today. */
    protected function interrupt(Member|Affiliation $holder, bool $endsMembership = false): MembershipInterrupt
    {
        $affiliation = $holder instanceof Affiliation ? $holder : $this->affiliationOf($holder);

        return MembershipInterrupt::factory()->createOne([
            'affiliation_id' => $affiliation->id,
            'members_fee_id' => MembersFee::factory()->createOne([
                'affiliation_id' => $affiliation->id,
                'fee_id' => Fee::factory()->createOne(['operator_id' => $affiliation->operator_id])->id,
                'activation_date' => now()->subMonth()->toDateString(),
                'deactivation_date' => now()->addMonth()->toDateString(),
            ])->id,
            'end_after_interrupt_end' => $endsMembership,
        ]);
    }
}
