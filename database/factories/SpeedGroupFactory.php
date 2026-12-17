<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SpeedGroup;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpeedGroup>
 */
class SpeedGroupFactory extends Factory
{
    /** @var class-string<SpeedGroup> */
    protected $model = SpeedGroup::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $ceil = Czech::pick([100, 300, 1000]) * 1_048_576;

        return [
            'name' => 'spoj '.Czech::site(),
            'd_ceil' => $ceil,
            'u_ceil' => $ceil,
        ];
    }
}
