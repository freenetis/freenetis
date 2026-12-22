<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Fees\DeductionDays;
use App\Domain\Fees\DeductionSchedule;
use App\Domain\Fees\Queries\FeesOfAffiliation;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Affiliation;
use App\Models\Enums\TransferKind;
use App\Models\Transfer;
use Carbon\CarbonImmutable;

/** Deductions as the monthly run books them since the affiliation began, so a recalculation of them changes nothing. */
trait DeductsFees
{
    private const int DEDUCT_DAY = 15;

    /**
     * @param  array<int, int>  $accounts  `AccountAttribute` => the operator's account
     * @return array<string, float> what was deducted of regular fees, by its day
     */
    private function deductFees(Account $credit, Affiliation $affiliation, array $accounts): array
    {
        if ($affiliation->entrance_date === null || $affiliation->isApplicant()) {
            return [];
        }

        $entered = CarbonImmutable::parse($affiliation->entrance_date->toDateString());
        $leaving = $affiliation->isFormer() && $affiliation->leaving_date !== null ? CarbonImmutable::parse($affiliation->leaving_date->toDateString()) : null;
        $last = CarbonImmutable::now()->startOfMonth()->subMonth()->setDay(self::DEDUCT_DAY);
        $schedule = new DeductionSchedule(new DeductionDays(self::DEDUCT_DAY));
        $rows = [];
        $regular = [];

        foreach ([
            ...$schedule->entrance($entered, $this->decimal($affiliation->entrance_fee), $this->decimal($affiliation->debt_payment_rate), $last),
            ...$schedule->regular($entered, $leaving, app(FeesOfAffiliation::class)->of($affiliation), $last),
        ] as $deduction) {
            $isRegular = $deduction->kind === TransferKind::MemberFee;
            $rows[] = [
                'tenant_id' => $credit->tenant_id,
                'operator_id' => $credit->operator_id,
                'origin_id' => $credit->id,
                'destination_id' => $accounts[$isRegular ? AccountAttribute::OPERATING : AccountAttribute::INFRASTRUCTURE],
                'type' => $deduction->kind->value,
                'datetime' => $deduction->day,
                'creation_datetime' => $deduction->day,
                'text' => $deduction->text,
                'amount' => $deduction->amount,
            ];

            if ($isRegular) {
                $regular[$deduction->day] = (float) $deduction->amount;
            }
        }

        Transfer::query()->insert($rows);

        return $regular;
    }

    /** @return numeric-string */
    private function decimal(?string $amount): string
    {
        return is_numeric($amount) ? $amount : '0';
    }
}
