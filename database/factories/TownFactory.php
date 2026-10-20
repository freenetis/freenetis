<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Town;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
        return [
            'zip_code' => Str::limit(fake()->sentence(), 10, ''),
            'town' => Str::limit(fake()->sentence(), 50, ''),
        ];
    }
}
