<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Watcher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Watcher>
 */
class WatcherFactory extends Factory
{
    /** @var class-string<Watcher> */
    protected $model = Watcher::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'aro_id' => fake()->numberBetween(1, 1000),
            'aro_type' => fake()->numberBetween(1, 1000),
            'type' => fake()->numberBetween(1, 1000),
            'fk_id' => fake()->numberBetween(1, 1000),
        ];
    }
}
