<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Subnet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subnet>
 */
class SubnetFactory extends Factory
{
    /** @var class-string<Subnet> */
    protected $model = Subnet::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'dhcp' => fake()->boolean(),
            'dhcp_expired' => fake()->boolean(),
            'dns' => fake()->boolean(),
        ];
    }
}
