<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Town;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Town>
 */
class TownFactory extends Factory
{
    /** @var class-string<Town> */
    protected $model = Town::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$zip, $town, $quarter] = Czech::town();

        return [
            'zip_code' => $zip,
            'town' => $town,
            'quarter' => $quarter,
        ];
    }
}
