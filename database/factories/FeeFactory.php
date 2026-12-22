<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumType;
use App\Models\Fee;
use Database\Factories\Support\AnyOperator;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fee>
 */
class FeeFactory extends Factory
{
    /** @var class-string<Fee> */
    protected $model = Fee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $from = Czech::faker()->dateTimeBetween('-10 years', '-1 year');

        return [
            'operator_id' => AnyOperator::id(...),
            'readonly' => false,
            'fee' => Czech::pick([150, 250, 300, 350, 400, 500]),
            'from' => $from->format('Y-m-d'),
            'to' => Czech::faker()->dateTimeBetween('+1 year', '+10 years')->format('Y-m-d'),
            'type_id' => EnumType::factory(),
            'name' => Czech::pick(['Základní', 'Poloviční', 'Dvě přípojky', 'Optika', 'Wi-Fi']),
        ];
    }
}
