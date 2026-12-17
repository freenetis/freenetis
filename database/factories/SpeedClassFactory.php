<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SpeedClass;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpeedClass>
 */
class SpeedClassFactory extends Factory
{
    /** @var class-string<SpeedClass> */
    protected $model = SpeedClass::class;

    /** @var list<array{string, int, int}> name, download and upload in Mbit/s */
    private const array TARIFFS = [
        ['MINI (16/8)', 16, 8],
        ['WIFI M (30/15)', 30, 15],
        ['WIFI L (40/20)', 40, 20],
        ['WIFI XL (50/25)', 50, 25],
        ['OPTIKA S (200/100)', 200, 100],
        ['OPTIKA M (400/200)', 400, 200],
        ['OPTIKA L (700/350)', 700, 350],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $down, $up] = Czech::pick(self::TARIFFS);

        return [
            'name' => $name,
            'd_ceil' => $down * 1_048_576,
            'd_rate' => (int) ($down * 1_048_576 * 0.3),
            'u_ceil' => $up * 1_048_576,
            'u_rate' => (int) ($up * 1_048_576 * 0.3),
        ];
    }
}
