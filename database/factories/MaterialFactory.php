<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Material;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /** @var class-string<Material> */
    protected $model = Material::class;

    /** @var list<array{string, string, float}> name, units, unit price */
    private const array MATERIALS = [
        ['Kabel UTP Cat5e venkovní', 'm', 9.5],
        ['Konektor RJ45', 'ks', 3.0],
        ['Anténa Ubiquiti LiteBeam 5AC', 'ks', 1590.0],
        ['Router MikroTik hAP ac²', 'ks', 1490.0],
        ['Stožár 2 m s držákem', 'ks', 420.0],
        ['Lišta vkládací 20x20', 'm', 18.0],
        ['Napájecí adaptér PoE 24 V', 'ks', 190.0],
        ['Optický patchcord SC/APC 2 m', 'ks', 85.0],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $units, $price] = Czech::pick(self::MATERIALS);

        return [
            'name' => $name,
            'default_units' => $units,
            'default_unit_price' => $price,
        ];
    }
}
