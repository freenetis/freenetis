<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\Iface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Iface>
 */
class IfaceFactory extends Factory
{
    /** @var class-string<Iface> */
    protected $model = Iface::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => fake()->numberBetween(1, 1000),
            'device_id' => Device::factory(),
        ];
    }
}
