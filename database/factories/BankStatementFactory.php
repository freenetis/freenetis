<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\BankStatement;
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
        return [
            'bank_account_id' => BankAccount::factory(),
        ];
    }
}
