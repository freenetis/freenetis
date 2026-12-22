<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\AccountAttribute;
use Database\Factories\Support\AnyOperator;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /** @var class-string<Account> */
    protected $model = Account::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'operator_id' => static fn (array $given): ?int => isset($given['affiliation_id']) ? null : AnyOperator::id(),
            'account_attribute_id' => AccountAttribute::factory(),
            'name' => Czech::fullName(),
        ];
    }
}
