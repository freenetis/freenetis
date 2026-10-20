<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceEngineer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceEngineer>
 */
class DeviceEngineerFactory extends Factory
{
    /** @var class-string<DeviceEngineer> */
    protected $model = DeviceEngineer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'user_id' => User::factory(),
        ];
    }
}
