<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\Subnet;
use App\Models\SubnetsOwner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubnetsOwner>
 */
class SubnetsOwnerFactory extends Factory
{
    /** @var class-string<SubnetsOwner> */
    protected $model = SubnetsOwner::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'subnet_id' => Subnet::factory(),
            'member_id' => Member::factory(),
            'redirect' => fake()->boolean(),
        ];
    }
}
