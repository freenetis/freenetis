<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LogQueue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogQueue>
 */
class LogQueueFactory extends Factory
{
    /** @var class-string<LogQueue> */
    protected $model = LogQueue::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => fake()->numberBetween(1, 1000),
            'state' => fake()->numberBetween(1, 1000),
            'description' => fake()->paragraph(),
        ];
    }
}
