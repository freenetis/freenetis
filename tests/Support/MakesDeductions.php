<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Operators\Actions\CreateOperator;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Fee;
use App\Models\Member;
use App\Models\Operator;
use App\Models\OperatorDefaultFee;
use App\Models\Transfer;
use Illuminate\Support\Carbon;

/** Operators with their accounts and members whose fees were deducted, as the monthly deduction books them. */
trait MakesDeductions
{
    use MakesMembers;

    /** An operator with a regular fee of 350 for everyone. */
    protected function newOperator(string $name): Operator
    {
        $operator = app(CreateOperator::class)->handle(Member::factory()->createOne(['name' => $name]), Carbon::parse('2005-01-01'));
        $fee = Fee::factory()->createOne([
            'operator_id' => $operator->id,
            'type_id' => Fee::query()->where('operator_id', $operator->id)->firstOrFail()->type_id,
            'fee' => 350,
            'name' => 'Základní',
        ]);
        OperatorDefaultFee::factory()->createOne(['fee_id' => $fee->id, 'activation_date' => '2005-01-01', 'deactivation_date' => null]);

        return $operator;
    }

    /** Who entered on 20 January 2026: the entrance fee of 1000 deducted in February, the regular one from February to June. */
    protected function payingMember(Operator $operator): Member
    {
        $member = $this->member(['type' => 2, 'entrance_date' => '2026-01-20', 'entrance_fee' => 1000, 'registration' => true], $operator);
        $credit = $this->creditAccountOf($this->affiliationOf($member));
        $this->deduct($credit, TransferKind::EntranceFee, '2026-02-15', 1000);

        foreach (range(2, 6) as $month) {
            $this->deduct($credit, TransferKind::MemberFee, "2026-0{$month}-15", 350);
        }

        return $member;
    }

    protected function deduct(Account $credit, TransferKind $kind, string $day, int $amount): Transfer
    {
        $operator = Operator::query()->findOrFail($credit->operator_id);
        $to = $this->accountOf($operator, $kind === TransferKind::EntranceFee ? AccountAttribute::INFRASTRUCTURE : AccountAttribute::OPERATING);
        $transfer = Transfer::factory()->createOne([
            'origin_id' => $credit->id, 'destination_id' => $to->id, 'type' => $kind, 'datetime' => $day, 'creation_datetime' => $day,
            'amount' => $amount, 'text' => 'Původní text',
        ]);
        $credit->update(['balance' => (float) $credit->balance - $amount]);
        $to->update(['balance' => (float) $to->balance + $amount]);

        return $transfer;
    }

    protected function accountOf(Operator $operator, int $attribute): Account
    {
        return Account::query()->where('operator_id', $operator->id)->where('account_attribute_id', $attribute)->firstOrFail();
    }

    /** @return list<string> `day amount` of each, the oldest first */
    protected function deductions(Member|Affiliation $holder, ?TransferKind $kind = null): array
    {
        $affiliation = $holder instanceof Affiliation ? $holder : $this->affiliationOf($holder);

        return array_values(Transfer::query()
            ->whereIn('origin_id', Account::query()->where('affiliation_id', $affiliation->id)->select('id'))
            ->when($kind, static fn ($query) => $query->where('type', $kind))
            ->orderBy('datetime')->orderBy('id')->get()
            ->map(static fn (Transfer $transfer): string => $transfer->datetime?->toDateString().' '.$transfer->amount)
            ->all());
    }
}
