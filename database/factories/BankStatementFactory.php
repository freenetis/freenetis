<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\BankStatement;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankStatement>
 */
class BankStatementFactory extends Factory
{
    /** @var class-string<BankStatement> */
    protected $model = BankStatement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $from = Czech::faker()->dateTimeBetween('-1 year', '-1 month');
        $opening = Czech::faker()->numberBetween(20, 400) * 1000;

        return [
            'bank_account_id' => BankAccount::factory(),
            'statement_number' => Czech::faker()->numberBetween(1, 12),
            'from' => $from,
            'to' => (clone $from)->modify('+1 month'),
            'opening_balance' => $opening,
            'closing_balance' => $opening + Czech::faker()->numberBetween(-20, 60) * 350,
        ];
    }
}
