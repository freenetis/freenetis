<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\Vlan;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IfacesVlan>
 */
class IfacesVlanFactory extends Factory
{
    /** @var class-string<IfacesVlan> */
    protected $model = IfacesVlan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'iface_id' => Iface::factory(),
            'vlan_id' => Vlan::factory(),
            'tagged' => Czech::faker()->boolean(),
        ];
    }
}
