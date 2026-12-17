<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\Enums\MonitorState;
use App\Models\MonitorHost;
use Database\Factories\Support\Czech;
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
            'state' => Czech::pick(MonitorState::cases()),
            'state_changed' => Czech::faker()->boolean(),
            'state_changed_date' => Czech::faker()->dateTimeBetween('-1 month', '-1 hour'),
            'last_attempt_date' => Czech::faker()->dateTimeBetween('-1 hour'),
        ];
    }
}
