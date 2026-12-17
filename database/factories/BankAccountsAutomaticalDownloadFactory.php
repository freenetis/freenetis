<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\BankAccountsAutomaticalDownload;
use App\Models\Enums\ActivityRule;
use Database\Factories\Support\Czech;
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
            'type' => Czech::pick(ActivityRule::cases()),
        ];
    }
}
