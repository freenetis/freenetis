<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SpeedClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SpeedClass>
 */
class SpeedClassFactory extends Factory
{
    /** @var class-string<SpeedClass> */
    protected $model = SpeedClass::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 50, ''),
            'd_ceil' => fake()->numberBetween(1, 1000),
            'd_rate' => fake()->numberBetween(1, 1000),
            'u_ceil' => fake()->numberBetween(1, 1000),
            'u_rate' => fake()->numberBetween(1, 1000),
        ];
    }
}
