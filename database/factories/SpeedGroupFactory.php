<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SpeedGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SpeedGroup>
 */
class SpeedGroupFactory extends Factory
{
    /** @var class-string<SpeedGroup> */
    protected $model = SpeedGroup::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 255, ''),
            'd_ceil' => fake()->numberBetween(1, 1000),
            'u_ceil' => fake()->numberBetween(1, 1000),
        ];
    }
}
