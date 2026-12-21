<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TenantType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantType>
 */
class TenantTypeFactory extends Factory
{
    /** @var class-string<TenantType> */
    protected $model = TenantType::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Typ '.$this->faker->unique()->numberBetween(1, 1_000_000),
            'modules' => [],
        ];
    }
}
