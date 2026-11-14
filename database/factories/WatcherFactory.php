<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\WatchedKind;
use App\Models\Enums\WatcherSubject;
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
            'aro_type' => fake()->randomElement(WatcherSubject::cases()),
            'aro_id' => fake()->numberBetween(1, 1000),
            'type' => fake()->randomElement(WatchedKind::cases()),
            'fk_id' => fake()->numberBetween(1, 1000),
        ];
    }
}
