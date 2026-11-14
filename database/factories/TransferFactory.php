<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\TransferKind;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /** @var class-string<Transfer> */
    protected $model = Transfer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(TransferKind::cases()),
            'amount' => fake()->randomFloat(2, 0, 10000),
        ];
    }
}
