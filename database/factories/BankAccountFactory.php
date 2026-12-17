<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\Enums\BankAccountKind;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    /** @var class-string<BankAccount> */
    protected $model = BankAccount::class;

    /** @var list<array{BankAccountKind, string, string}> kind, name, bank code */
    private const array BANKS = [
        [BankAccountKind::Fio, 'Fio banka - běžný účet', '2010'],
        [BankAccountKind::Raiffeisenbank, 'Raiffeisenbank - běžný účet', '5500'],
        [BankAccountKind::UniCredit, 'UniCredit Bank - spořicí účet', '2700'],
        [BankAccountKind::Other, 'Česká spořitelna - běžný účet', '0800'],
        [BankAccountKind::Other, 'Komerční banka - běžný účet', '0100'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$kind, $name, $bank] = Czech::pick(self::BANKS);

        return [
            'type' => $kind,
            'name' => $name,
            'account_nr' => Czech::faker()->numerify('##########'),
            'bank_nr' => $bank,
        ];
    }
}
