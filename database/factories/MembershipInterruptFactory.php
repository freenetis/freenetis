<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembershipInterrupt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipInterrupt>
 */
class MembershipInterruptFactory extends Factory
{
    /** @var class-string<MembershipInterrupt> */
    protected $model = MembershipInterrupt::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'end_after_interrupt_end' => fake()->numberBetween(1, 1000),
        ];
    }
}
