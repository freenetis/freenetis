<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankTransfer;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankTransfer>
 */
class BankTransferFactory extends Factory
{
    /** @var class-string<BankTransfer> */
    protected $model = BankTransfer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'number' => Czech::faker()->numberBetween(1, 400),
            'variable_symbol' => Czech::faker()->numberBetween(100000, 99999999),
            'constant_symbol' => Czech::pick([308, 558, 3558]),
        ];
    }
}
