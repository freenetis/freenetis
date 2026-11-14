<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\Enums\MonitorState;
use App\Models\MonitorHost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitorHost>
 */
class MonitorHostFactory extends Factory
{
    /** @var class-string<MonitorHost> */
    protected $model = MonitorHost::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'state' => fake()->randomElement(MonitorState::cases()),
            'state_changed' => fake()->boolean(),
        ];
    }
}
