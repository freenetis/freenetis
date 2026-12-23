<?php

declare(strict_types=1);

namespace App\Domain\Fees\Queries;

use App\Domain\Fees\FeePeriod;
use App\Domain\Fees\RegularFees;
use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\MembersFee;
use App\Models\OperatorDefaultFee;
use Illuminate\Database\Eloquent\Builder;

/** The regular fees an affiliation is deducted, the lowest priority first as in the legacy `Fee_Model`. */
final readonly class FeesOfAffiliation
{
    public function __construct(private RegularFeeType $type) {}

    public function of(Affiliation $affiliation): RegularFees
    {
        return new RegularFees(
            $this->periods(MembersFee::query()->where('affiliation_id', $affiliation->id)),
            $this->periods(OperatorDefaultFee::query()->where('operator_id', $affiliation->operator_id)),
        );
    }

    public function ofOperator(int $operator): RegularFees
    {
        return new RegularFees([], $this->periods(OperatorDefaultFee::query()->where('operator_id', $operator)));
    }

    /**
     * @param  Builder<MembersFee>|Builder<OperatorDefaultFee>  $query
     * @return list<FeePeriod>
     */
    private function periods(Builder $query): array
    {
        $type = $this->type->id();
        $periods = [];

        foreach ($query->with('fee')->orderBy('priority')->orderBy('id')->get() as $given) {
            $fee = $given->fee;

            if ($fee instanceof Fee && $fee->type_id === $type) {
                $periods[] = new FeePeriod($fee->fee, $fee->name, $given->activation_date->toDateString(), $given->deactivation_date?->toDateString());
            }
        }

        return $periods;
    }
}
