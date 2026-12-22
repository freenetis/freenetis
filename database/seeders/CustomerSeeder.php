<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Operators\Actions\CreateOperator;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\Operator;
use App\Models\OperatorDefaultFee;
use App\Models\Transfer;
use App\Models\User;
use App\Models\VariableSymbol;
use Database\Factories\Support\Czech;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * The second operator in the tenant of the association: a firm with customers of its own, one who is a member of the
 * association too and one who left it.
 */
class CustomerSeeder extends Seeder
{
    use DeductsFees;

    public const string FIRM = 'Vlára Net s.r.o.';

    private const int PRICE = 390;

    /** @var list<array{string, string}> */
    private const array CUSTOMERS = [['Radim', 'Hruška'], ['Lenka', 'Vaculíková'], ['Ondřej', 'Smetana']];

    private Operator $operator;

    public function run(CreateOperator $create): void
    {
        $this->operator = $create->handle(Member::factory()->createOne([
            'name' => self::FIRM,
            'organization_identifier' => '29345678',
            'vat_organization_identifier' => 'CZ29345678',
            'address_point_id' => AddressPoint::query()->orderBy('id')->firstOrFail()->id,
        ]), Carbon::parse('2018-05-14'));

        $internet = Fee::factory()->createOne([
            'operator_id' => $this->operator->id,
            'name' => 'Internet Domácnost',
            'type_id' => CatalogueSeeder::REGULAR_FEE,
            'fee' => self::PRICE,
            'readonly' => false,
            'special_type_id' => null,
            'from' => '2018-05-14',
            'to' => '2040-12-31',
        ]);
        OperatorDefaultFee::factory()->createOne([
            'fee_id' => $internet->id,
            'activation_date' => '2018-05-14',
            'deactivation_date' => '2040-12-31',
        ]);

        foreach ($this->customers() as $index => $member) {
            $this->customer($member, $internet, $index);
        }

        FinanceSeeder::balances();
    }

    /** @return list<Member> */
    private function customers(): array
    {
        $new = array_map($this->person(...), self::CUSTOMERS);
        $association = Affiliation::query()->whereRelation('operator', 'member_id', OperatorSeeder::ASSOCIATION)->orderBy('id');
        $active = (clone $association)->where('type', 2)->with('member')->firstOrFail()->member;
        $left = (clone $association)->where('type', Affiliation::FORMER)->with('member')->firstOrFail()->member;

        return array_values(array_filter([...$new, $active, $left]));
    }

    /** @param  array{string, string}  $person */
    private function person(array $person): Member
    {
        [$name, $surname] = $person;
        $member = Member::factory()->createOne(['name' => $name.' '.$surname, 'address_point_id' => AddressPoint::query()->orderBy('id')->firstOrFail()->id]);
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'name' => $name,
            'surname' => $surname,
            'login' => Czech::login($name, $surname),
            'password_is_onetime' => false,
        ]);

        return $member;
    }

    private function customer(Member $member, Fee $fee, int $index): void
    {
        $since = now()->subMonths(8 + 5 * $index)->startOfMonth();
        $affiliation = Affiliation::factory()->createOne([
            'member_id' => $member->id,
            'operator_id' => $this->operator->id,
            'kind' => AffiliationKind::Customer,
            'type' => $this->type()->id,
            'registration' => true,
            'entrance_date' => $since->toDateString(),
        ]);
        MembersFee::factory()->createOne([
            'affiliation_id' => $affiliation->id,
            'fee_id' => $fee->id,
            'activation_date' => $since->toDateString(),
            'deactivation_date' => '2040-12-31',
            'comment' => '',
        ]);
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'affiliation_id' => $affiliation->id,
            'account_attribute_id' => AccountAttribute::CREDIT,
            'name' => (string) $member->name,
            'balance' => '0.00',
        ]);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => sprintf('29%04d', $member->id)]);
        $this->months($account, $affiliation, $index);
    }

    /** The types are a catalogue the administrator extends, so the firm has one of its own. */
    private function type(): EnumType
    {
        return EnumType::query()->firstOrCreate(['type_id' => EnumTypeName::MEMBER_TYPES, 'value' => 'Zákazník'], ['read_only' => false]);
    }

    /** Every month charged since the beginning; every third customer has not paid the last one. */
    private function months(Account $account, Affiliation $affiliation, int $index): void
    {
        $received = $this->operator->accounts()->where('account_attribute_id', 684000)->firstOrFail();
        /** @var array<int, int> $accounts */
        $accounts = $this->operator->accounts()->pluck('id', 'account_attribute_id')->all();
        $charged = array_keys($this->deductFees($account, $affiliation, $accounts));

        foreach ($index % 3 === 0 ? array_slice($charged, 0, -1) : $charged as $day) {
            $this->move($received, $account, 'Platba za připojení', Carbon::parse($day)->startOfMonth()->addDays(6));
        }
    }

    private function move(Account $from, Account $to, string $text, Carbon $when): void
    {
        Transfer::factory()->createOne([
            'origin_id' => $from->id,
            'destination_id' => $to->id,
            'member_id' => $to->member_id,
            'type' => null,
            'amount' => self::PRICE,
            'text' => $text,
            'datetime' => $when,
            'creation_datetime' => $when,
        ]);
    }
}
