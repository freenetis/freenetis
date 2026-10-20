<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumType;
use App\Models\Fee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fee>
 */
class FeeFactory extends Factory
{
    /** @var class-string<Fee> */
    protected $model = Fee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'readonly' => fake()->boolean(),
            'fee' => fake()->randomFloat(2, 0, 10000),
            'from' => fake()->date(),
            'to' => fake()->date(),
            'type_id' => EnumType::factory(),
        ];
    }
}
