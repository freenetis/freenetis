<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApprovalType;
use App\Models\Enums\ApprovalRule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApprovalType>
 */
class ApprovalTypeFactory extends Factory
{
    /** @var class-string<ApprovalType> */
    protected $model = ApprovalType::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 100, ''),
            'comment' => fake()->paragraph(),
            'type' => fake()->randomElement(ApprovalRule::cases()),
            'majority_percent' => fake()->numberBetween(1, 1000),
            'aro_group_id' => fake()->numberBetween(1, 1000),
            'min_suggest_amount' => fake()->numberBetween(1, 1000),
        ];
    }
}
