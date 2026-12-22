<?php

declare(strict_types=1);

namespace App\Domain\Operators\Actions;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\Member;
use App\Models\Operator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Makes a member an operator with what the legacy installation gave the association: the fees a state of membership
 * stands for, which nobody edits, and the accounts money is booked on. A bank account brings its own when it is added.
 */
final readonly class CreateOperator
{
    /** The type of the fees below (`enum_types`): a regular member fee, as the legacy installation numbers it. */
    private const int REGULAR_FEE = 35;

    /** @var array<int, string> `special_type_id` => name, both as the legacy installation has them */
    private const array FEES = [
        1 => 'Membership interrupt',
        2 => 'Fee-free regular member',
        3 => 'Non-member',
        4 => 'Honorary member',
    ];

    /** @var array<int, string> accounting code => name */
    private const array ACCOUNTS = [
        211000 => 'Pokladna',
        221101 => 'Provozní účet',
        221102 => 'Účet infrastruktury',
        311000 => 'Účet odběratelů',
        321000 => 'Účet dodavatelů',
        684000 => 'Přijaté členské příspěvky',
    ];

    public function handle(Member $member, ?CarbonInterface $founded = null): Operator
    {
        return DB::transaction(function () use ($member, $founded): Operator {
            $operator = Operator::query()->create([
                'member_id' => $member->id,
                'founded_on' => $founded?->toDateString(),
            ]);

            $this->fees($operator);
            $this->accounts($operator);

            return $operator;
        });
    }

    private function fees(Operator $operator): void
    {
        $type = $this->regularFee();

        foreach (self::FEES as $special => $name) {
            Fee::query()->create([
                'operator_id' => $operator->id,
                'name' => $name,
                'fee' => 0,
                'readonly' => true,
                'type_id' => $type,
                'special_type_id' => $special,
                'from' => '1970-01-01',
                'to' => '9999-12-31',
            ]);
        }
    }

    /** An installation started empty has no types of fees yet. */
    private function regularFee(): int
    {
        $fees = EnumTypeName::query()->firstOrCreate(['type_name' => 'Fees types'])->id;

        return EnumType::query()->where('type_id', $fees)->find(self::REGULAR_FEE)->id
            ?? EnumType::query()->firstOrCreate(['type_id' => $fees, 'value' => 'regular member fee'], ['read_only' => true])->id;
    }

    private function accounts(Operator $operator): void
    {
        foreach (self::ACCOUNTS as $code => $name) {
            AccountAttribute::query()->find($code) ?? AccountAttribute::query()->forceCreate(['id' => $code, 'name' => $name]);
            Account::query()->create([
                'operator_id' => $operator->id,
                'member_id' => $operator->member_id,
                'account_attribute_id' => $code,
                'name' => $name,
                'balance' => 0,
            ]);
        }
    }
}
