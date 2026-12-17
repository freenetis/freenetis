<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AccountAttribute;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountAttribute>
 */
class AccountAttributeFactory extends Factory
{
    /** @var class-string<AccountAttribute> */
    protected $model = AccountAttribute::class;

    /** @var list<string> */
    private const array NAMES = [
        'Pokladna', 'Bankovní účty', 'Odběratelé', 'Dodavatelé', 'Spotřeba materiálu',
        'Tržby z prodeje služeb', 'Přijaté členské příspěvky', 'Ostatní služby',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->numberBetween(1, 100000),
            'name' => Czech::pick(self::NAMES),
        ];
    }
}
