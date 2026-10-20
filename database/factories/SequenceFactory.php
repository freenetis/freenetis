<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Sequence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Sequence>
 */
class SequenceFactory extends Factory
{
    /** @var class-string<Sequence> */
    protected $model = Sequence::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 100, ''),
            'prefix' => Str::limit(fake()->sentence(), 20, ''),
            'starting_value' => fake()->numberBetween(1, 1000),
            'num_length' => fake()->numberBetween(1, 1000),
            'active' => fake()->boolean(),
            'type' => fake()->numberBetween(1, 1000),
        ];
    }
}
