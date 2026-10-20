<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Vlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vlan>
 */
class VlanFactory extends Factory
{
    /** @var class-string<Vlan> */
    protected $model = Vlan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [];
    }
}
