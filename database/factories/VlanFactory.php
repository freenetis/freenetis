<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Vlan;
use Database\Factories\Support\Czech;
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
        return [
            'name' => Czech::site().' - '.Czech::pick(['optika', 'klienti', 'kamery', 'AP', 'správa']),
            // High tags, clear of the low ones tests write by hand.
            'tag_802_1q' => Czech::faker()->unique()->numberBetween(1000, 4094),
        ];
    }
}
