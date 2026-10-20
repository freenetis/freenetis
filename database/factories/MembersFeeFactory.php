<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembersFee>
 */
class MembersFeeFactory extends Factory
{
    /** @var class-string<MembersFee> */
    protected $model = MembersFee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'fee_id' => Fee::factory(),
            'member_id' => Member::factory(),
            'activation_date' => fake()->date(),
            'priority' => fake()->numberBetween(1, 1000),
            'comment' => fake()->paragraph(),
        ];
    }
}
