<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\AccountAttribute;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\SequenceKind;
use App\Models\Enums\TransferKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Sequence;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesDeductions;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** The membership in the form of a member, and the deductions that follow it: legacy `members/edit`. */
class MemberAffiliationEditTest extends TestCase
{
    use MakesDeductions;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array ALL = [
        'members.view', 'members.edit', 'members.type.edit', 'members.entrance_date.edit', 'members.entrance_date.view', 'members.en_fee.edit',
        'members.debit.edit', 'members.registration.edit',
    ];

    private const int REGULAR = 2;

    private Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        app(Settings::class)->set('finance_enabled', true);
        app(Settings::class)->set('deduct_day', 15);
        app(Settings::class)->set('member_sequence_numbers_enabled', true);

        DB::statement("select setval('enum_type_names_id_seq', 1000), setval('enum_types_id_seq', 1000)");
        $types = EnumTypeName::query()->find(EnumTypeName::MEMBER_TYPES) ?? EnumTypeName::query()->forceCreate(['id' => EnumTypeName::MEMBER_TYPES, 'type_name' => 'Member type']);
        foreach ([Affiliation::APPLICANT => 'Applicant', self::REGULAR => 'Regular member', 3 => 'Honorary member', Affiliation::FORMER => 'Former member'] as $id => $value) {
            EnumType::query()->find($id) ?? EnumType::query()->forceCreate(['id' => $id, 'type_id' => $types->id, 'value' => $value]);
        }

        $this->operator = $this->newOperator('Sdružení');
    }

    public function test_the_membership_is_a_group_of_the_form(): void
    {
        $member = $this->paying();
        $id = $this->affiliationOf($member)->id;
        $this->numbers();

        $answer = $this->open($member);
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());

        $answer->assertJsonPath('meta.groups.0.name', "affiliation_{$id}")->assertJsonPath('meta.groups.0.label', 'Členství');
        $this->assertSame([
            "affiliation_{$id}_type" => self::REGULAR,
            "affiliation_{$id}_sequence_id" => null,
            "affiliation_{$id}_sequence_number" => null,
            "affiliation_{$id}_entrance_date" => '2026-01-20',
            "affiliation_{$id}_entrance_fee" => 1000,
            "affiliation_{$id}_debt_payment_rate" => null,
            "affiliation_{$id}_registration" => true,
        ], $answer->json('data'));
        $this->assertSame([self::REGULAR, 3], array_column((array) ($this->field($answer, "affiliation_{$id}_type")['options'] ?? []), 'value'));
        $this->assertSame('Datum vstupu', $this->field($answer, "affiliation_{$id}_entrance_date")['label'] ?? null);
    }

    public function test_each_live_affiliation_has_a_group_headed_by_its_operator(): void
    {
        $member = $this->paying();
        $firm = $this->newOperator('Firma');
        $third = $this->newOperator('Bývalá');
        $customer = $this->affiliate($member, ['kind' => AffiliationKind::Customer, 'type' => 3, 'entrance_date' => '2026-01-20'], $firm);
        $this->affiliate($member, ['type' => Affiliation::FORMER], $third);

        $this->assertSame(['Členství – Sdružení', 'Zákazník – Firma'], array_column((array) $this->open($member)->json('meta.groups'), 'label'));

        $this->save($member, ["affiliation_{$customer->id}_type" => self::REGULAR])->assertOk();
        $this->assertSame(self::REGULAR, $customer->refresh()->type);
    }

    public function test_an_applicant_has_no_type_number_and_entrance_date(): void
    {
        $member = $this->member(['type' => Affiliation::APPLICANT, 'entrance_date' => null], $this->operator);
        $this->numbers();
        $id = $this->affiliationOf($member)->id;

        $this->assertSame(
            ["affiliation_{$id}_entrance_fee", "affiliation_{$id}_debt_payment_rate", "affiliation_{$id}_registration"],
            array_keys((array) $this->open($member)->json('data')),
        );
        $this->save($member, ["affiliation_{$id}_type" => self::REGULAR, "affiliation_{$id}_entrance_fee" => 500])->assertOk();
        $this->assertSame([Affiliation::APPLICANT, '500.00'], [$this->affiliationOf($member)->type, $this->affiliationOf($member)->entrance_fee]);
    }

    /** @param  list<string>  $columns */
    #[DataProvider('rights')]
    public function test_a_field_without_its_right_is_missing_and_dropped(string $right, array $columns): void
    {
        $member = $this->paying();
        $this->numbers();
        $affiliation = $this->affiliationOf($member);
        $user = $this->userWith('members.view', 'members.edit', $right);

        $this->assertSame(
            array_map(static fn (string $column): string => "affiliation_{$affiliation->id}_{$column}", $columns),
            array_keys((array) $this->open($member, $user)->json('data')),
        );

        $this->save($member, ["affiliation_{$affiliation->id}_type" => 3, "affiliation_{$affiliation->id}_registration" => false], $user)->assertOk();
        $affiliation->refresh();
        $this->assertSame($right === 'members.type.edit' ? 3 : self::REGULAR, $affiliation->type);
        $this->assertSame($right !== 'members.registration.edit', $affiliation->registration);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rights(): array
    {
        return [
            'the type, with the number' => ['members.type.edit', ['type', 'sequence_id', 'sequence_number']],
            'the entrance date' => ['members.entrance_date.edit', ['entrance_date']],
            'the entrance fee' => ['members.en_fee.edit', ['entrance_fee']],
            'the instalment' => ['members.debit.edit', ['debt_payment_rate']],
            'the application form' => ['members.registration.edit', ['registration']],
        ];
    }

    public function test_an_own_right_opens_ones_own_membership_only(): void
    {
        $member = $this->paying();
        $own = $this->grant(User::factory()->createOne(['member_id' => $member->id]), 'members.view.own', 'members.edit.own', 'members.registration.edit.own');

        $this->open($member, $own);
        $this->actingAs($own)->getJson("/app/v1/members/{$this->paying()->id}/edit")->assertForbidden();
    }

    public function test_without_finance_there_is_no_money_in_the_form_and_none_moves(): void
    {
        $member = $this->paying();
        $id = $this->affiliationOf($member)->id;
        app(Settings::class)->set('finance_enabled', false);

        $this->open($member)->assertJsonMissingPath("data.affiliation_{$id}_entrance_fee")->assertJsonMissingPath("data.affiliation_{$id}_debt_payment_rate");
        $this->save($member, ["affiliation_{$id}_entrance_date" => '2026-03-20'])->assertOk();
        $this->assertCount(6, $this->deductions($member));
    }

    /** @param  array<string, mixed>  $changes */
    #[DataProvider('refused')]
    public function test_it_refuses(array $changes, string $column, string $message): void
    {
        $sequence = $this->numbers();
        $taken = $this->member(['type' => self::REGULAR, 'sequence_id' => $sequence->id, 'sequence_number' => 'A007'], $this->operator);
        $member = $this->paying();
        $id = $this->affiliationOf($member)->id;
        $input = [];

        foreach ($changes as $name => $value) {
            $input["affiliation_{$id}_{$name}"] = $value === 'SEQUENCE' ? $sequence->id : $value;
        }

        $this->save($member, $input)->assertUnprocessable()->assertJsonPath("errors.affiliation_{$id}_{$column}.0", $message);
        $this->assertSame('A007', $this->affiliationOf($taken)->sequence_number);
    }

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function refused(): array
    {
        return [
            'no type' => [['type' => null], 'type', 'Pole Typ člena musí být vyplněno.'],
            'an applicant' => [['type' => Affiliation::APPLICANT], 'type', 'Pole Typ člena musí být vybráno ze seznamu.'],
            'a former member' => [['type' => Affiliation::FORMER], 'type', 'Pole Typ člena musí být vybráno ze seznamu.'],
            'no entrance date' => [['entrance_date' => null], 'entrance_date', 'Pole Datum vstupu musí být vyplněno.'],
            'before the operator' => [['entrance_date' => '2004-12-31'], 'entrance_date', 'Datum vstupu nemůže být před založením provozovatele (1. 1. 2005).'],
            'a negative fee' => [['entrance_fee' => -1], 'entrance_fee', 'Pole Vstupní příspěvek musí mít hodnotu minimálně 0.'],
            'a number without a sequence' => [['sequence_number' => 'A001'], 'sequence_id', 'Pole Číselná řada musí být vyplněno.'],
            'a sequence without a number' => [['sequence_id' => 'SEQUENCE'], 'sequence_number', 'Pole Pořadové číslo musí být vyplněno.'],
            'a number of another sequence' => [['sequence_id' => 'SEQUENCE', 'sequence_number' => 'B001'], 'sequence_number', 'Číslo neodpovídá zvolené řadě. Řada začíná číslem A005.'],
            'a number under the start' => [['sequence_id' => 'SEQUENCE', 'sequence_number' => 'A004'], 'sequence_number', 'Číslo neodpovídá zvolené řadě. Řada začíná číslem A005.'],
            'a number taken' => [['sequence_id' => 'SEQUENCE', 'sequence_number' => 'A007'], 'sequence_number', 'Toto pořadové číslo už má někdo jiný.'],
        ];
    }

    public function test_a_day_stored_before_the_operator_was_founded_stands(): void
    {
        $member = $this->member(['type' => self::REGULAR, 'entrance_date' => '2004-05-01'], $this->operator);
        $id = $this->affiliationOf($member)->id;

        $this->save($member, ["affiliation_{$id}_type" => 3])->assertOk();
        $this->assertSame(3, $this->affiliationOf($member)->type);
    }

    public function test_a_number_is_offered_for_the_sequence_and_ones_own_comes_back(): void
    {
        $sequence = $this->numbers();
        $this->member(['type' => self::REGULAR, 'sequence_id' => $sequence->id, 'sequence_number' => 'A005'], $this->operator);
        $this->member(['type' => self::REGULAR, 'sequence_id' => $sequence->id, 'sequence_number' => 'A007'], $this->operator);
        $member = $this->paying();
        $affiliation = $this->affiliationOf($member);
        $ask = fn (int $of): TestResponse => $this->actingAs($this->userWith(...self::ALL))->getJson("/app/v1/affiliations/{$affiliation->id}/sequence-number?sequence={$of}")->assertOk();

        $answer = $ask($sequence->id)->assertExactJson(['value' => 'A006', 'notice' => null]);
        ContractSchema::assertMatches('app/derivedValue', (string) $answer->getContent());

        $affiliation->update(['sequence_id' => $sequence->id, 'sequence_number' => 'A123']);
        $ask($sequence->id)->assertJsonPath('value', 'A123');

        $short = Sequence::factory()->createOne(['operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'prefix' => 'Z', 'num_length' => 1, 'starting_value' => 9]);
        $this->member(['type' => self::REGULAR, 'sequence_id' => $short->id, 'sequence_number' => 'Z9'], $this->operator);
        $ask($short->id)->assertExactJson(['value' => null, 'notice' => 'V řadě už není volné číslo.']);

        $foreign = Sequence::factory()->createOne(['operator_id' => $this->newOperator('Firma')->id, 'type' => SequenceKind::Member]);
        $ask($foreign->id)->assertJsonPath('value', null);
        $this->actingAs($this->userWith('members.view', 'members.edit'))->getJson("/app/v1/affiliations/{$affiliation->id}/sequence-number?sequence={$sequence->id}")->assertForbidden();
    }

    public function test_an_inactive_sequence_stays_with_who_has_it(): void
    {
        $sequence = $this->numbers();
        $member = $this->member(['type' => self::REGULAR, 'entrance_date' => '2026-01-20', 'sequence_id' => $sequence->id, 'sequence_number' => 'X-old'], $this->operator);
        $sequence->update(['active' => false]);
        $id = $this->affiliationOf($member)->id;

        $this->assertSame([$sequence->id], array_column((array) ($this->field($this->open($member), "affiliation_{$id}_sequence_id")['options'] ?? []), 'value'));
        $this->save($member, ["affiliation_{$id}_type" => 3])->assertOk();
        $this->open($this->paying())->assertJsonMissingPath("data.affiliation_{$id}_sequence_id");
    }

    public function test_a_change_that_moves_money_is_asked_about_first(): void
    {
        $member = $this->paying();
        $affiliation = $this->affiliationOf($member);
        $other = $this->creditAccountOf($this->member(['type' => self::REGULAR], $this->operator));
        $this->deduct($other, TransferKind::EntranceFee, '2026-05-15', 100);
        $change = ["affiliation_{$affiliation->id}_entrance_date" => '2026-03-20', "affiliation_{$affiliation->id}_debt_payment_rate" => 400];

        $asked = $this->save($member, $change)->assertConflict();
        ContractSchema::assertMatches('app/confirmAnswer', (string) $asked->getContent());
        $asked->assertJsonPath('message', 'Uložením se přepočítají už stržené příspěvky a změní se stav účtu člena.')->assertJsonPath('confirm.sections', [[
            'title' => null,
            'rows' => [
                ['label' => 'Zruší se srážky vstupního příspěvku', 'count' => 1, 'amount' => 1000],
                ['label' => 'Strhne se vstupní příspěvek', 'count' => 2, 'amount' => 800],
                ['label' => 'Zruší se srážky členských příspěvků', 'count' => 2, 'amount' => 700],
                ['label' => 'Stav účtu', 'money' => ['from' => -2750, 'to' => -1850]],
            ],
        ]]);
        $this->assertSame('2026-01-20', $affiliation->refresh()->getRawOriginal('entrance_date'));
        $this->assertCount(6, $this->deductions($member));
        $this->assertSame(0, Activity::query()->where('subject_type', 'affiliations')->count());

        $this->save($member, $change, confirm: 'ffffffffffffffffffffffffffffffff')->assertConflict();
        $token = $asked->json('confirm.token');
        $this->save($member, $change, confirm: is_string($token) ? $token : '')->assertOk();

        $this->assertSame('2026-03-20', $affiliation->refresh()->getRawOriginal('entrance_date'));
        $this->assertSame(['2026-04-15 400.00', '2026-05-15 400.00'], $this->deductions($member, TransferKind::EntranceFee));
        $this->assertSame(['2026-04-15 350.00', '2026-05-15 350.00', '2026-06-15 350.00'], $this->deductions($member, TransferKind::MemberFee));
        $this->assertSame('-1850.00', $member->accounts()->firstOrFail()->balance);
        $this->assertSame(['900.00', '1050.00'], [
            $this->accountOf($this->operator, AccountAttribute::INFRASTRUCTURE)->balance,
            $this->accountOf($this->operator, AccountAttribute::OPERATING)->balance,
        ]);
        $this->assertSame(1, Activity::query()->where('subject_type', 'affiliations')->where('event', 'updated')->count());
    }

    public function test_a_yes_to_an_impact_that_is_another_one_by_now_is_asked_about_again(): void
    {
        $member = $this->paying();
        $affiliation = $this->affiliationOf($member);
        $change = ["affiliation_{$affiliation->id}_entrance_fee" => 0];
        $token = $this->save($member, $change)->assertConflict()->json('confirm.token');
        $this->deduct($affiliation->creditAccount()->firstOrFail(), TransferKind::MemberFee, '2026-07-15', 350);

        $asked = $this->save($member, $change, confirm: is_string($token) ? $token : '')->assertConflict();

        $asked->assertJsonPath('confirm.sections.0.rows.1.money', ['from' => -3100, 'to' => -2100]);
        $this->assertNotSame($token, $asked->json('confirm.token'));
        $this->assertCount(7, $this->deductions($member));
    }

    public function test_the_deductions_that_went_stay_in_the_audit_log(): void
    {
        $member = $this->paying();
        $affiliation = $this->affiliationOf($member);
        $change = ["affiliation_{$affiliation->id}_entrance_fee" => 600];
        $token = $this->save($member, $change)->json('confirm.token');
        $this->save($member, $change, confirm: is_string($token) ? $token : '')->assertOk();

        $activity = Activity::query()->where('subject_type', 'accounts')->sole();
        $this->assertSame(['old' => ['balance' => '-2750.00'], 'attributes' => ['balance' => '-2350.00']], $activity->attribute_changes?->all());
        $deductions = (array) $activity->getProperty('deductions.0');
        $this->assertSame(['1000.00', 'Původní text', '2026-02-15'], [data_get($deductions, 'removed.0.amount'), data_get($deductions, 'removed.0.text'), data_get($deductions, 'removed.0.day')]);
        $this->assertSame(['600.00', '2026-02-15'], [data_get($deductions, 'added.0.amount'), data_get($deductions, 'added.0.day')]);
    }

    public function test_an_entrance_date_a_hundred_years_ago_is_a_typo_even_where_the_founding_is_not_known(): void
    {
        $this->operator->update(['founded_on' => null]);
        $member = $this->paying();
        $name = "affiliation_{$this->affiliationOf($member)->id}_entrance_date";

        $this->save($member, [$name => '0206-01-20'])->assertUnprocessable()->assertJsonValidationErrorFor($name);
    }

    public function test_a_former_affiliation_sent_anyway_is_left_alone(): void
    {
        $member = $this->paying();
        $former = $this->affiliate($member, ['type' => Affiliation::FORMER, 'entrance_date' => '2020-01-01'], $this->newOperator('Bývalá'));

        $this->save($member, ["affiliation_{$former->id}_type" => 3, "affiliation_{$former->id}_entrance_date" => '2021-01-01'])->assertOk();

        $this->assertSame([Affiliation::FORMER, '2020-01-01'], [$former->refresh()->type, $former->getRawOriginal('entrance_date')]);
    }

    public function test_a_change_that_moves_no_money_is_saved_at_once(): void
    {
        $member = $this->paying();
        $affiliation = $this->affiliationOf($member);

        $this->save($member, [
            "affiliation_{$affiliation->id}_type" => 3,
            "affiliation_{$affiliation->id}_registration" => false,
            "affiliation_{$affiliation->id}_debt_payment_rate" => 1000,
        ])->assertOk();

        $affiliation->refresh();
        $this->assertSame([3, false, '1000.00'], [$affiliation->type, $affiliation->registration, $affiliation->debt_payment_rate]);
        $this->assertCount(6, $this->deductions($member));
    }

    public function test_a_change_of_two_affiliations_is_asked_about_together(): void
    {
        $member = $this->paying();
        $firm = $this->newOperator('Firma');
        $this->payingMember($firm);
        $second = $this->affiliate($member, ['type' => self::REGULAR, 'entrance_date' => '2026-01-20', 'entrance_fee' => 0], $firm);
        $this->creditAccountOf($second);
        $first = $this->affiliationOf($member);

        $asked = $this->save($member, ["affiliation_{$first->id}_entrance_fee" => 0, "affiliation_{$second->id}_entrance_fee" => 200])->assertConflict();

        $this->assertSame(['Sdružení', 'Firma'], $asked->json('confirm.sections.*.title'));
    }

    private function paying(): Member
    {
        return $this->payingMember($this->operator);
    }

    private function numbers(): Sequence
    {
        return Sequence::factory()->createOne([
            'operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'name' => 'Členové', 'prefix' => 'A', 'num_length' => 3, 'starting_value' => 5,
        ]);
    }

    /** @return TestResponse<Response> */
    private function open(Member $member, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->userWith(...self::ALL))->getJson("/app/v1/members/{$member->id}/edit")->assertOk();
    }

    /**
     * What the frontend sends: the form as it opened with the changes over it.
     *
     * @param  array<string, mixed>  $changes
     * @return TestResponse<Response>
     */
    private function save(Member $member, array $changes, ?User $user = null, ?string $confirm = null): TestResponse
    {
        $user ??= $this->userWith(...self::ALL);
        $form = $this->open($member, $user);
        $version = $form->json('meta.version');

        return $this->actingAs($user)->putJson("/app/v1/members/{$member->id}", [...(array) $form->json('data'), ...$changes], [
            'If-Match' => '"'.(is_string($version) ? $version : '').'"',
            ...$confirm === null ? [] : ['X-Confirm' => $confirm],
        ]);
    }

    /**
     * @param  TestResponse<Response>  $answer
     * @return array<array-key, mixed>
     */
    private function field(TestResponse $answer, string $name): array
    {
        return (array) collect((array) $answer->json('meta.groups'))->flatMap(static fn (mixed $group): array => (array) data_get($group, 'fields'))->firstWhere('name', $name);
    }
}
