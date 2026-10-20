<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    /** @var class-string<BankAccount> */
    protected $model = BankAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 254, ''),
            'type' => fake()->numberBetween(1, 1000),
        ];
    }
}
