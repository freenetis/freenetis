<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AllowedSubnet;
use App\Models\Member;
use App\Models\Subnet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllowedSubnet>
 */
class AllowedSubnetFactory extends Factory
{
    /** @var class-string<AllowedSubnet> */
    protected $model = AllowedSubnet::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'subnet_id' => Subnet::factory(),
            'enabled' => fake()->boolean(),
        ];
    }
}
