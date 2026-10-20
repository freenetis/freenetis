<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AccountAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountAttribute>
 */
class AccountAttributeFactory extends Factory
{
    /** @var class-string<AccountAttribute> */
    protected $model = AccountAttribute::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->numberBetween(1, 100000),
        ];
    }
}
