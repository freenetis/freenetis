<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\BankAccountsAutomaticalDownload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccountsAutomaticalDownload>
 */
class BankAccountsAutomaticalDownloadFactory extends Factory
{
    /** @var class-string<BankAccountsAutomaticalDownload> */
    protected $model = BankAccountsAutomaticalDownload::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'bank_account_id' => BankAccount::factory(),
            'type' => fake()->numberBetween(1, 1000),
            'email_enabled' => fake()->boolean(),
            'sms_enabled' => fake()->boolean(),
        ];
    }
}
