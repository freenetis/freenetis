<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /** @var class-string<Country> */
    protected $model = Country::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'country_name' => Str::limit(fake()->sentence(), 100, ''),
            'country_iso' => Str::upper(Str::random(3)),
            'country_code' => Str::upper(Str::random(4)),
            'enabled' => fake()->boolean(),
        ];
    }
}
