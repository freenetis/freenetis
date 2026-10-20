<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\DhcpLease;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DhcpLease>
 */
class DhcpLeaseFactory extends Factory
{
    /** @var class-string<DhcpLease> */
    protected $model = DhcpLease::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'ip_address' => fake()->ipv4(),
            'mac_address' => fake()->macAddress(),
            'hostname' => Str::limit(fake()->sentence(), 255, ''),
            'start' => fake()->dateTime(),
            'end' => fake()->dateTime(),
            'count' => fake()->numberBetween(1, 1000),
        ];
    }
}
