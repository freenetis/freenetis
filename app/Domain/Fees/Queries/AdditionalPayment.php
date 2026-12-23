<?php

declare(strict_types=1);

namespace App\Domain\Fees\Queries;

use App\Domain\Fees\DeductionDays;
use App\Domain\Fees\FeePeriod;
use App\Models\Affiliation;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;

/**
 * What an applicant connected before entering owes for that time: the regular fee of the operator for each month from
 * the one they were connected in to the last the ordinary deductions leave out. Legacy
 * `Members_fee_Model::calculate_additional_payment_of_applicant()` counts up to two years more for who enters in
 * January up to the day of the deduction.
 */
final readonly class AdditionalPayment
{
    public function __construct(private FeesOfAffiliation $fees, private Settings $settings) {}

    /** @return numeric-string */
    public function of(Affiliation $affiliation, CarbonImmutable $entrance): string
    {
        $connected = $affiliation->applicant_connected_from?->toDateString();
        $sum = '0.00';

        if ($connected === null) {
            return $sum;
        }

        $days = new DeductionDays($this->settings->int('deduct_day'));
        $fees = $this->fees->ofOperator($affiliation->operator_id);
        $ordinary = $days->firstFor($entrance);

        for ($day = $days->in(CarbonImmutable::parse($connected)); $day->lessThan($ordinary); $day = $days->after($day)) {
            $fee = $fees->on($day->toDateString());
            $sum = bcadd($sum, $fee instanceof FeePeriod ? $fee->amount : '0', 2);
        }

        return $sum;
    }
}
