<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Fee;
use App\Models\OperatorDefaultFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperatorDefaultFee>
 */
class OperatorDefaultFeeFactory extends Factory
{
    /** @var class-string<OperatorDefaultFee> */
    protected $model = OperatorDefaultFee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'fee_id' => Fee::factory(),
            'activation_date' => '2005-03-01',
            'deactivation_date' => '2040-12-31',
            'comment' => '',
        ];
    }
}
