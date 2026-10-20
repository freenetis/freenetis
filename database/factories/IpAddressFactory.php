<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\IpAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpAddress>
 */
class IpAddressFactory extends Factory
{
    /** @var class-string<IpAddress> */
    protected $model = IpAddress::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'dhcp' => fake()->boolean(),
            'gateway' => fake()->boolean(),
            'service' => fake()->boolean(),
            'dns' => fake()->boolean(),
        ];
    }
}
