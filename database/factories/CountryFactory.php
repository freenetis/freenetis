<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Country;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /** @var class-string<Country> */
    protected $model = Country::class;

    /** @var list<array{string, string, string}> name, ISO code, dialling code - English and unprefixed, as the legacy table has them */
    private const array COUNTRIES = [
        ['Czech Republic', 'CZE', '420'],
        ['Slovakia', 'SVK', '421'],
        ['Poland', 'POL', '48'],
        ['Germany', 'DEU', '49'],
        ['Austria', 'AUT', '43'],
        ['Hungary', 'HUN', '36'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $iso, $code] = Czech::pick(self::COUNTRIES);

        return [
            'country_name' => $name,
            'country_iso' => $iso,
            'country_code' => $code,
        ];
    }
}
