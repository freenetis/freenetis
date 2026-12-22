<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Models\Enums\TransferKind;
use Carbon\CarbonImmutable;

/**
 * Which deductions a membership comes to up to the last day the operator deducted that kind of fee: legacy
 * `Accounts_Controller::recalculate_entrance_fees()` and `recalculate_member_fees()`.
 */
final readonly class DeductionSchedule
{
    public function __construct(private DeductionDays $days) {}

    /**
     * The entrance fee by its monthly instalments, the last of them the rest; without an instalment all at once.
     *
     * @param  numeric-string  $fee
     * @param  numeric-string  $instalment
     * @return list<Deduction>
     */
    public function entrance(CarbonImmutable $entered, string $fee, string $instalment, ?CarbonImmutable $last): array
    {
        $left = bcadd($fee, '0', 2);
        $part = bccomp($instalment, '0', 2) > 0 ? bcadd($instalment, '0', 2) : $left;
        $deductions = [];

        for ($day = $this->days->firstFor($entered); $last instanceof CarbonImmutable && $day->lessThanOrEqualTo($last) && bccomp($left, '0', 2) > 0; $day = $this->days->after($day)) {
            $amount = bccomp($part, $left, 2) > 0 ? $left : $part;
            $deductions[] = new Deduction(TransferKind::EntranceFee, $day->toDateString(), $amount, (string) __('fees.entrance'));
            $left = bcsub($left, $amount, 2);
        }

        return $deductions;
    }

    /**
     * The regular fee of each month, a free one left out; who left is not deducted on the first day after leaving.
     *
     * @return list<Deduction>
     */
    public function regular(CarbonImmutable $entered, ?CarbonImmutable $leaving, RegularFees $fees, ?CarbonImmutable $last): array
    {
        $end = $leaving instanceof CarbonImmutable ? $this->days->firstFor($leaving) : null;
        $deductions = [];

        for ($day = $this->days->firstFor($entered); $last instanceof CarbonImmutable && $day->lessThanOrEqualTo($last); $day = $this->days->after($day)) {
            if ($end instanceof CarbonImmutable && $day->greaterThanOrEqualTo($end)) {
                break;
            }

            $fee = $fees->on($day->toDateString());

            if ($fee instanceof FeePeriod && bccomp($fee->amount, '0', 2) !== 0) {
                $deductions[] = new Deduction(TransferKind::MemberFee, $day->toDateString(), bcadd($fee->amount, '0', 2), $fee->name ?? (string) __('fees.regular'));
            }
        }

        return $deductions;
    }
}
