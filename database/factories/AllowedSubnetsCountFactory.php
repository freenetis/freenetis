<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AllowedSubnetsCount;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllowedSubnetsCount>
 */
class AllowedSubnetsCountFactory extends Factory
{
    /** @var class-string<AllowedSubnetsCount> */
    protected $model = AllowedSubnetsCount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'count' => fake()->numberBetween(1, 1000),
        ];
    }
}
