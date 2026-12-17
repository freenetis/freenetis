<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Town;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AddressPoint>
 */
class AddressPointFactory extends Factory
{
    /** @var class-string<AddressPoint> */
    protected $model = AddressPoint::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'country_id' => Country::factory(),
            'town_id' => Town::factory(),
            'street_number' => Czech::houseNumber(),
        ];
    }
}
