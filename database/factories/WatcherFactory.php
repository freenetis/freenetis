<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\WatchedKind;
use App\Models\Enums\WatcherSubject;
use App\Models\Watcher;
use Database\Factories\Support\Czech;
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
            'aro_type' => Czech::pick(WatcherSubject::cases()),
            'aro_id' => Czech::faker()->numberBetween(1, 1000),
            'type' => Czech::pick(WatchedKind::cases()),
            'fk_id' => Czech::faker()->numberBetween(1, 1000),
        ];
    }
}
