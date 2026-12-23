<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Domain\Members\Actions\AddAffiliation;
use App\Domain\Tenants\Actions\GiveRole;
use App\Exceptions\Conflict;
use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\SequenceKind;
use App\Models\Enums\TransferKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Models\Operator;
use App\Models\Sequence;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\Transfer;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesDeductions;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** An applicant is approved or refused, a membership ends and goes on: legacy `members/approve_applicant` to `restore_membership`. */
class MembershipWorkflowTest extends TestCase
{
    use MakesDeductions;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array APPROVING = [
        'members.view', 'members.edit', 'members.new', 'members.entrance_date.edit', 'accounts.transfers.new', 'variable_symbols.edit',
        'members.registration.edit', 'members.comment.edit', 'members.qos_ceil.edit', 'members.qos_rate.edit', 'members.delete',
        'members.type.edit', 'members.leaving_date.view', 'members.entrance_date.view',
    ];

    private const int REGULAR = 2;

    private Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-20 12:00:00');
        $this->withHeader('Accept-Language', 'cs');

        foreach (['finance_enabled' => true, 'deduct_day' => 15, 'member_sequence_numbers_enabled' => true, 'variable_key_generator_id' => 'member_id',
            'self_registration_enable_additional_payment' => true, 'self_registration_enable_approval_without_registration' => true,
            'former_member_auto_device_remove' => true, 'former_member_auto_device_remove_delay' => 0] as $key => $value) {
            app(Settings::class)->set($key, $value);
        }

        DB::statement("select setval('enum_type_names_id_seq', 1000), setval('enum_types_id_seq', 1000)");
        $types = EnumTypeName::query()->find(EnumTypeName::MEMBER_TYPES) ?? EnumTypeName::query()->forceCreate(['id' => EnumTypeName::MEMBER_TYPES, 'type_name' => 'Member type']);
        foreach ([Affiliation::APPLICANT => 'Applicant', self::REGULAR => 'Regular member', 3 => 'Honorary member', Affiliation::FORMER => 'Former member'] as $id => $value) {
            EnumType::query()->find($id) ?? EnumType::query()->forceCreate(['id' => $id, 'type_id' => $types->id, 'value' => $value]);
        }

        $this->operator = $this->newOperator('Sdružení');
        // Fees are deducted up to the day the operator deducted them from somebody last.
        $this->payingMember($this->operator);
    }

    public function test_the_form_of_an_approval_offers_what_the_reader_may_give(): void
    {
        $applicant = $this->applicant(['applicant_connected_from' => '2026-04-20']);

        $answer = $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$applicant->id}/approval/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());

        $this->assertSame(['approval', 'additional_payment'], array_column((array) $answer->json('meta.groups'), 'name'));
        $answer->assertJsonPath('data.entrance_date', '2026-06-20')
            ->assertJsonPath('data.generate_variable_symbol', true)
            ->assertJsonPath('data.allow_additional_payment', true)
            ->assertJsonPath('data.additional_payment', 1050);
        $this->assertNull($answer->json('meta.version'));

        $this->actingAs($this->userWith('members.view', 'members.edit'))
            ->getJson("/app/v1/affiliations/{$applicant->id}/approval/create")->assertForbidden();
    }

    public function test_who_approves_is_offered_the_next_number_and_chooses_the_symbol_beside_it(): void
    {
        $applicant = $this->applicant();
        $sequence = Sequence::factory()->createOne(['operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'prefix' => 'A', 'starting_value' => 5, 'num_length' => 3]);

        $number = "affiliations/{$applicant->id}/sequence-number";
        $answer = $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$applicant->id}/approval/create")->assertOk()
            ->assertJsonPath('meta.groups.0.fields.2.derive_from.uri', $number);
        $fields = (array) $answer->json('meta.groups.0.fields');
        $this->assertSame(['entrance_date', 'sequence_id', 'sequence_number', 'generate_variable_symbol', 'variable_symbol'], array_slice(array_column($fields, 'name'), 0, 5));
        $this->assertSame(['full', 1, 1, 1, 1], array_slice(array_column($fields, 'span'), 0, 5));

        $this->getJson("/app/v1/{$number}?sequence={$sequence->id}")->assertOk()->assertExactJson(['value' => 'A005', 'notice' => null]);

        $this->actingAs($this->userWith('members.view', 'members.edit'))->getJson("/app/v1/{$number}?sequence={$sequence->id}")->assertForbidden();
    }

    public function test_an_applicant_becomes_a_member_with_an_account_a_symbol_a_number_and_a_role(): void
    {
        $role = Role::findOrCreate('Člen');
        app(Settings::class)->set('member_role_id', $role->id);
        $applicant = $this->applicant(['applicant_connected_from' => '2026-04-20'], locked: true);
        $sequence = Sequence::factory()->createOne(['operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'prefix' => 'A', 'starting_value' => 5, 'num_length' => 3]);

        $answer = $this->approve($applicant, [
            'entrance_date' => '2026-06-20', 'sequence_id' => $sequence->id, 'sequence_number' => 'A005', 'registration' => true,
            'comment' => 'Doporučil soused', 'generate_variable_symbol' => true, 'allow_additional_payment' => true, 'additional_payment' => 1050,
        ])->assertOk()->assertJsonPath('data.id', $applicant->member_id)->assertJsonPath('meta.message', 'Žadatel byl přijat za člena.');
        ContractSchema::assertMatches('app/membershipChanged', (string) $answer->getContent());

        $applicant->refresh();
        $member = Member::query()->findOrFail($applicant->member_id);
        $this->assertSame([self::REGULAR, '2026-06-20', 'A005', true], [
            $applicant->type, $applicant->entrance_date?->toDateString(), $applicant->sequence_number, $applicant->registration,
        ]);
        $this->assertSame([false, 'Doporučil soused'], [$member->locked, $member->comment]);
        $account = $applicant->creditAccount()->firstOrFail();
        $this->assertSame([(string) $member->id], $account->variableSymbols()->pluck('variable_symbol')->all());
        $this->assertSame('-1050.00', $account->balance);
        $this->assertSame('Doplatek členských příspěvků za dobu před členstvím', Transfer::query()->where('origin_id', $account->id)->firstOrFail()->text);
        $this->assertTrue($member->mainUser()->firstOrFail()->hasRole('Člen'));
    }

    public function test_the_payment_is_not_charged_where_it_is_not_ticked_and_a_forged_one_is_dropped(): void
    {
        $applicant = $this->applicant(['applicant_connected_from' => '2026-04-20']);
        $this->approve($applicant, ['entrance_date' => '2026-06-20', 'allow_additional_payment' => false])->assertOk();
        $this->assertSame('0.00', $applicant->creditAccount()->firstOrFail()->balance);

        app(Settings::class)->set('self_registration_enable_additional_payment', false);
        $other = $this->applicant(['applicant_connected_from' => '2026-04-20']);
        $this->approve($other, ['entrance_date' => '2026-06-20', 'allow_additional_payment' => true, 'additional_payment' => 1050])->assertOk();
        $this->assertSame('0.00', $other->creditAccount()->firstOrFail()->balance);
    }

    public function test_the_payment_follows_the_entrance_date(): void
    {
        $applicant = $this->applicant(['applicant_connected_from' => '2025-11-20']);
        $payment = fn (string $entrance): TestResponse => $this->actingAs($this->clerk())
            ->getJson("/app/v1/affiliations/{$applicant->id}/additional-payment?entrance_date={$entrance}");

        ContractSchema::assertMatches('app/derivedValue', (string) $payment('2026-01-10')->assertOk()->getContent());
        // November, December and January; legacy counted two years more for who enters in January.
        $payment('2026-01-20')->assertJsonPath('value', 1050);
        $payment('2025-11-25')->assertJsonPath('value', 350);
        $payment('2027-01-01')->assertUnprocessable();
    }

    public function test_an_entrance_in_the_past_asks_for_the_deductions_it_brings(): void
    {
        $applicant = $this->applicant();
        $input = ['entrance_date' => '2026-04-01'];

        $token = $this->approve($applicant, $input)->assertConflict()->json('confirm.token');
        $this->assertSame(Affiliation::APPLICANT, $applicant->refresh()->type);
        $this->assertIsString($token);

        $this->approve($applicant, $input, $token)->assertOk();
        $this->assertSame(['2026-04-15 350.00', '2026-05-15 350.00', '2026-06-15 350.00'], $this->deductions($applicant, TransferKind::MemberFee));
    }

    public function test_an_approval_is_refused_for_who_is_no_applicant_any_more_and_for_wrong_values(): void
    {
        $applicant = $this->applicant();
        $taken = $this->creditAccountOf($this->affiliationOf($this->payingMemberWithoutAccount()));
        VariableSymbol::factory()->createOne(['account_id' => $taken->id, 'operator_id' => $this->operator->id, 'variable_symbol' => '12345']);

        $this->approve($applicant, ['entrance_date' => '2026-06-21'])->assertUnprocessable()
            ->assertJsonPath('errors.entrance_date.0', 'Datum vstupu nemůže být v budoucnosti.');
        $this->approve($applicant, ['entrance_date' => '2026-06-20', 'generate_variable_symbol' => false, 'variable_symbol' => '12345'])->assertUnprocessable()
            ->assertJsonPath('errors.variable_symbol.0', 'Tento variabilní symbol už má někdo jiný.');

        $this->approve($applicant, ['entrance_date' => '2026-06-20'])->assertOk();
        $this->approve($applicant, ['entrance_date' => '2026-06-20'])->assertForbidden();
    }

    public function test_a_symbol_the_applicant_has_already_is_kept(): void
    {
        $applicant = $this->applicant();
        $account = $this->creditAccountOf($applicant);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'operator_id' => $this->operator->id, 'variable_symbol' => '777']);

        $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$applicant->id}/approval/create")
            ->assertJsonPath('data.generate_variable_symbol', false);
        $this->approve($applicant, ['entrance_date' => '2026-06-20', 'generate_variable_symbol' => false, 'variable_symbol' => '777'])->assertOk();

        $this->assertSame(1, Account::query()->where('affiliation_id', $applicant->id)->count());
        $this->assertSame(['777'], $account->variableSymbols()->pluck('variable_symbol')->all());
    }

    public function test_several_are_approved_at_once_and_one_that_cannot_be_leaves_the_others(): void
    {
        $sequence = Sequence::factory()->createOne(['operator_id' => $this->operator->id, 'type' => SequenceKind::Member, 'prefix' => 'A', 'starting_value' => 5, 'num_length' => 3]);
        $first = $this->applicant(['applicant_connected_from' => '2026-04-20']);
        $second = $this->applicant();
        $already = $this->applicant();
        $ids = "{$first->id},{$second->id},{$already->id}";

        $form = $this->actingAs($this->clerk())->getJson("/app/v1/approvals/create?affiliations={$ids}")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());
        $form->assertJsonPath('meta.submit.uri', "approvals?affiliations={$ids}");
        $this->assertStringContainsString('hromadně nestrhává', (string) json_encode($form->json(), JSON_UNESCAPED_UNICODE));

        $already->update(['type' => self::REGULAR]);
        $answer = $this->bulk($ids, ['entrance_date' => '2026-06-20', 'sequence_id' => $sequence->id])->assertOk()
            ->assertJsonPath('meta.message', 'Přijato žadatelů: 2 z 3.');
        ContractSchema::assertMatches('app/membershipsChanged', (string) $answer->getContent());

        $this->assertStringContainsString('Už to není žadatel', (string) json_encode($answer->json('meta.warnings'), JSON_UNESCAPED_UNICODE));
        $this->assertSame(['A005', 'A006'], [$first->refresh()->sequence_number, $second->refresh()->sequence_number]);
        $this->assertSame([(string) $first->member_id], $first->creditAccount()->firstOrFail()->variableSymbols()->pluck('variable_symbol')->all());
        $this->assertSame('0.00', $first->creditAccount()->firstOrFail()->balance);
    }

    public function test_who_may_not_approve_learns_nothing_of_who_is_no_longer_an_applicant(): void
    {
        $member = $this->affiliationOf($this->withMainUser($this->payingMemberWithoutAccount()));

        foreach ([$this->userWith(), $this->userWith('members.view')] as $reader) {
            $this->actingAs($reader)->postJson("/app/v1/approvals?affiliations={$member->id}", ['entrance_date' => '2026-06-20'])->assertForbidden();
            $this->getJson("/app/v1/approvals/create?affiliations={$member->id}")->assertForbidden();
        }

        $this->actingAs($this->clerk())->getJson("/app/v1/approvals/create?affiliations={$member->id}")->assertConflict();
    }

    public function test_one_who_is_gone_or_approved_meanwhile_does_not_stop_the_others(): void
    {
        $applicant = $this->applicant();
        $member = $this->affiliationOf($this->withMainUser($this->payingMemberWithoutAccount()));
        $ids = "{$applicant->id},{$member->id},999999";

        $this->actingAs($this->clerk())->getJson("/app/v1/approvals/create?affiliations={$ids}")->assertOk()
            ->assertJsonPath('meta.submit.uri', "approvals?affiliations={$applicant->id}");
        $this->bulk($ids, ['entrance_date' => '2026-06-20'])->assertOk()->assertJsonPath('meta.message', 'Přijato žadatelů: 1 z 2.')
            ->assertJsonPath('meta.warnings.2', 'Jeden z vybraných už neexistuje.');
    }

    public function test_the_payment_of_who_was_connected_nobody_knows_when_is_written_by_hand(): void
    {
        $applicant = $this->applicant();

        $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$applicant->id}/approval/create")->assertOk()
            ->assertJsonPath('data.allow_additional_payment', false)->assertJsonPath('data.additional_payment', 0);
        $this->approve($applicant, ['entrance_date' => '2026-06-20', 'allow_additional_payment' => true, 'additional_payment' => 200])->assertOk();
        $this->assertSame('-200.00', $applicant->creditAccount()->firstOrFail()->balance);
    }

    public function test_who_works_in_another_tenant_is_not_locked_out_with_the_membership(): void
    {
        $member = $this->withMainUser($this->payingMemberWithoutAccount());
        app(GiveRole::class)->handle($member->mainUser()->firstOrFail(), Role::findOrCreate('Správce'), Tenant::factory()->createOne()->id);

        $answer = $this->end($this->affiliationOf($member), '2026-06-18');
        $answer->assertOk()->assertJsonPath('meta.warnings.0', 'Přihlášení zůstalo povolené, protože uživatel pracuje i v jiné organizaci.');
        $this->assertFalse($member->refresh()->locked);
        $this->assertTrue($this->affiliationOf($member)->isFormer());
    }

    public function test_calling_off_an_end_calls_off_the_interrupt_that_is_only_to_come(): void
    {
        $affiliation = $this->affiliationOf($this->payingMemberWithoutAccount());
        $affiliation->update(['leaving_date' => '2026-07-31']);
        $fee = MembersFee::factory()->createOne(['affiliation_id' => $affiliation->id, 'activation_date' => '2026-07-01', 'deactivation_date' => '2026-07-31']);
        $interrupt = MembershipInterrupt::factory()->createOne(['affiliation_id' => $affiliation->id, 'members_fee_id' => $fee->id, 'end_after_interrupt_end' => 1]);

        $this->restore($affiliation, [])->assertOk();
        $this->assertSame(0, (int) $interrupt->refresh()->end_after_interrupt_end);
    }

    public function test_the_money_of_several_is_agreed_to_at_once(): void
    {
        $first = $this->applicant();
        $second = $this->applicant();
        $ids = "{$first->id},{$second->id}";

        $token = $this->bulk($ids, ['entrance_date' => '2026-05-01'])->assertConflict()->json('confirm.token');
        $this->assertIsString($token);
        $this->assertSame(0, Account::query()->whereIn('affiliation_id', [$first->id, $second->id])->count());

        $this->bulk($ids, ['entrance_date' => '2026-05-01'], $token)->assertOk()->assertJsonPath('meta.message', 'Přijato žadatelů: 2 z 2.');
        $this->assertSame(['2026-05-15 350.00', '2026-06-15 350.00'], $this->deductions($first));
        $this->assertSame(['2026-05-15 350.00', '2026-06-15 350.00'], $this->deductions($second));
    }

    public function test_the_form_for_several_says_who_has_no_application(): void
    {
        $without = $this->applicant(['name' => 'Bez Přihlášky']);
        $with = $this->applicant(['name' => 'Má Přihlášku', 'registration' => true]);

        $form = $this->actingAs($this->clerk())->getJson("/app/v1/approvals/create?lang=cs&affiliations={$without->id},{$with->id}")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());
        $form->assertJsonPath('meta.groups.0.notices', [['tone' => 'warning', 'text' => 'Přihlášku nemá: Bez Přihlášky.']]);
        $this->assertStringNotContainsString('Přihlášku nemá', (string) json_encode($form->json('meta.groups.0.description'), JSON_UNESCAPED_UNICODE));

        $this->getJson("/app/v1/approvals/create?lang=cs&affiliations={$with->id}")->assertOk()->assertJsonMissingPath('meta.groups.0.notices');
    }

    public function test_what_is_picked_has_to_be_of_one_operator_and_be_there(): void
    {
        $here = $this->applicant();
        $there = $this->affiliate($this->withMainUser($this->member(['type' => null], $this->operator)), ['type' => Affiliation::APPLICANT], $this->newOperator('Firma'));

        $this->bulk("{$here->id},{$there->id}", ['entrance_date' => '2026-06-20'])->assertConflict();
        $this->bulk('999999', ['entrance_date' => '2026-06-20'])->assertNotFound();
        $this->bulk('1;drop', ['entrance_date' => '2026-06-20'])->assertNotFound();
        $this->bulk('', ['entrance_date' => '2026-06-20'])->assertNotFound();
        $this->getJson('/app/v1/approvals/create?affiliations[]=1')->assertNotFound();
        $this->bulk(implode(',', range(1, 201)), ['entrance_date' => '2026-06-20'])->assertConflict();

        $this->actingAs($this->userWith('members.view'))->postJson("/app/v1/approvals?affiliations={$here->id}", ['entrance_date' => '2026-06-20'])->assertForbidden();
    }

    public function test_a_refused_applicant_is_archived_with_their_people_and_devices(): void
    {
        $applicant = $this->applicant();
        $member = Member::query()->findOrFail($applicant->member_id);
        $user = $member->mainUser()->firstOrFail();
        $device = Device::factory()->createOne(['user_id' => $user->id]);
        $address = IpAddress::factory()->createOne(['member_id' => $member->id]);

        $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$applicant->id}/refusal/create")->assertOk()->assertJsonPath('data', ['deleted_note' => null]);
        $this->postJson("/app/v1/affiliations/{$applicant->id}/refusal", ['deleted_note' => 'Mimo dosah'])->assertOk()
            ->assertJsonPath('meta.message', 'Žadatel byl odmítnut a archivován.');

        $this->assertSoftDeleted($member);
        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($device);
        $this->assertModelMissing($address);
        $this->assertSame('Mimo dosah', Activity::query()->where('subject_type', 'members')->where('event', 'archived')->firstOrFail()->getProperty('note'));

        $archivist = $this->userWith(...self::APPROVING, ...['members.view_archived', 'members.restore', 'logs.view', 'users.view']);
        $this->actingAs($archivist)->getJson("/app/v1/members/{$member->id}")->assertOk()->assertJsonPath('data.archived.note', 'Mimo dosah')
            ->assertJsonPath('data.affiliations.0.sections.account', false)
            ->assertJsonPath('data.main_user.id', $user->id)->assertJsonPath('data.affiliations.0.actions', [])
            ->assertJsonPath('data.actions', ['restore']);
        $this->getJson("/app/v1/members/{$member->id}/users")->assertOk()->assertJsonPath('data.0.id', $user->id);
        $this->getJson('/app/v1/members?filter[archive][is][0]=archived')->assertOk()->assertJsonPath('data.0.id', $member->id);

        $this->putJson("/app/v1/members/{$member->id}/restoration")->assertOk();
        $this->assertNotSoftDeleted($member);
        $this->assertNotSoftDeleted($user);
        $this->assertNotSoftDeleted($device);
    }

    public function test_who_is_something_to_another_operator_loses_the_application_only(): void
    {
        $member = $this->withMainUser($this->member(['type' => self::REGULAR, 'entrance_date' => '2026-01-20'], $this->operator));
        $application = $this->affiliate($member, ['type' => Affiliation::APPLICANT], $this->newOperator('Firma'));

        $this->actingAs($this->clerk())->postJson("/app/v1/affiliations/{$application->id}/refusal")->assertOk()
            ->assertJsonPath('meta.message', 'Přihláška byla odmítnuta.');

        $this->assertModelMissing($application);
        $this->assertNotSoftDeleted($member);
    }

    public function test_a_membership_with_the_last_day_in_the_past_ends_at_once(): void
    {
        $member = $this->withMainUser($this->payingMember($this->operator));
        $affiliation = $this->affiliationOf($member);
        $device = Device::factory()->createOne(['user_id' => $member->mainUser()->firstOrFail()->id]);
        $this->accountOf($this->operator, AccountAttribute::OPERATING);

        $token = $this->end($affiliation, '2026-04-30')->assertConflict()->json('confirm.token');
        $this->assertSame(self::REGULAR, $affiliation->refresh()->type);
        $this->assertIsString($token);

        $this->end($affiliation, '2026-04-30', $token)->assertOk()->assertJsonPath('meta.message', 'Členství bylo ukončeno.');
        $affiliation->refresh();
        $this->assertSame([Affiliation::FORMER, '2026-04-30'], [$affiliation->type, $affiliation->leaving_date?->toDateString()]);
        $this->assertTrue($member->refresh()->locked);
        $this->assertSoftDeleted($device);
        $this->assertSame(['2026-02-15 350.00', '2026-03-15 350.00', '2026-04-15 350.00'], $this->deductions($affiliation, TransferKind::MemberFee));
        $this->assertSame(['2026-02-15 1000.00'], $this->deductions($affiliation, TransferKind::EntranceFee));
    }

    public function test_a_later_last_day_is_only_written_down_and_the_night_after_it_ends_the_membership(): void
    {
        $member = $this->payingMember($this->operator);
        $affiliation = $this->affiliationOf($member);

        $this->end($affiliation, '2026-06-20')->assertOk()->assertJsonPath('meta.message', 'Posledním dnem členství bude 20. 6. 2026.');
        $this->assertSame([self::REGULAR, false], [$affiliation->refresh()->type, (bool) $member->refresh()->locked]);

        $this->night();
        $this->assertSame(self::REGULAR, $affiliation->refresh()->type);

        $this->travelTo('2026-06-21 00:05:00');
        $this->night();
        $this->assertSame([Affiliation::FORMER, true], [$affiliation->refresh()->type, $member->refresh()->locked]);
    }

    public function test_a_last_day_before_the_first_one_and_an_ended_membership_are_refused(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));

        $this->end($affiliation, '2026-01-19')->assertUnprocessable()->assertJsonPath('errors.leaving_date.0', 'Členství nemůže skončit dřív, než začalo.');

        $affiliation->update(['type' => Affiliation::FORMER, 'leaving_date' => '2026-06-01']);
        $this->end($affiliation, '2026-06-10')->assertForbidden();
    }

    public function test_who_is_still_with_another_operator_keeps_the_login_and_the_devices(): void
    {
        $member = $this->withMainUser($this->payingMember($this->operator));
        $this->affiliate($member, ['type' => self::REGULAR, 'entrance_date' => '2026-01-20'], $this->newOperator('Firma'));
        $device = Device::factory()->createOne(['user_id' => $member->mainUser()->firstOrFail()->id]);

        $this->end($this->affiliationOf($member), '2026-06-19')->assertOk();

        $this->assertSame(Affiliation::FORMER, $this->affiliationOf($member)->type);
        $this->assertFalse((bool) $member->refresh()->locked);
        $this->assertNotSoftDeleted($device);
    }

    public function test_the_devices_of_who_left_wait_for_the_months_the_settings_say(): void
    {
        app(Settings::class)->set('former_member_auto_device_remove_delay', 2);
        $member = $this->withMainUser($this->payingMember($this->operator));
        $device = Device::factory()->createOne(['user_id' => $member->mainUser()->firstOrFail()->id]);
        $this->end($this->affiliationOf($member), '2026-06-19')->assertOk();
        $this->assertNotSoftDeleted($device);

        $this->travelTo('2026-08-19 00:05:00');
        $this->night();
        $this->assertNotSoftDeleted($device);

        $this->travelTo('2026-08-20 00:05:00');
        $this->night();
        $this->assertSoftDeleted($device);
    }

    public function test_a_former_member_comes_back_and_the_time_between_is_deducted(): void
    {
        $member = $this->payingMember($this->operator);
        $affiliation = $this->affiliationOf($member);
        $this->end($affiliation, '2026-04-30', $this->tokenOf($this->end($affiliation, '2026-04-30')))->assertOk();
        MembershipTransfer::factory()->createOne(['from_affiliation_id' => $affiliation->id, 'to_affiliation_id' => $this->affiliationOf($this->member())->id]);

        $form = $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$affiliation->id}/reinstatement/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());
        $form->assertJsonPath('data.type', self::REGULAR);

        $token = $this->tokenOf($this->restore($affiliation, ['type' => 3]));
        $this->restore($affiliation, ['type' => 3], $token)->assertOk()->assertJsonPath('meta.message', 'Členství bylo obnoveno.');

        $affiliation->refresh();
        $this->assertSame([3, null, '2026-01-20'], [$affiliation->type, $affiliation->leaving_date, $affiliation->entrance_date?->toDateString()]);
        $this->assertFalse($member->refresh()->locked);
        $this->assertCount(5, $this->deductions($affiliation, TransferKind::MemberFee));
        $this->assertSame(0, $affiliation->outgoingMembershipTransfers()->count());
    }

    public function test_a_planned_end_is_called_off_with_the_interrupt_that_was_to_bring_it(): void
    {
        $affiliation = $this->affiliationOf($this->payingMember($this->operator));
        $interrupt = $this->interrupt($affiliation, endsMembership: true);
        $affiliation->update(['type' => 3, 'leaving_date' => '2026-07-31']);

        $form = $this->actingAs($this->clerk())->getJson("/app/v1/affiliations/{$affiliation->id}/reinstatement/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());
        $this->restore($affiliation, [])->assertOk();

        $this->assertSame([3, null], [$affiliation->refresh()->type, $affiliation->leaving_date]);
        $this->assertFalse((bool) MembershipInterrupt::query()->findOrFail($interrupt->id)->end_after_interrupt_end);
        $this->restore($affiliation, [])->assertForbidden();
    }

    public function test_the_notification_settings_are_saved(): void
    {
        $member = $this->member(['notification_by_email' => true, 'notification_by_sms' => true, 'notification_by_redirection' => false], $this->operator);
        $clerk = $this->userWith('members.view', 'members.notification_settings.edit');

        $form = $this->actingAs($clerk)->getJson("/app/v1/members/{$member->id}/notification-settings/edit")->assertOk();
        $version = $form->json('meta.version');
        $this->assertIsString($version);
        $this->putJson("/app/v1/members/{$member->id}/notification-settings", ['notification_by_sms' => false, 'notification_by_redirection' => true], ['If-Match' => '"'.$version.'"'])->assertOk();

        $member->refresh();
        $this->assertSame([true, true, false], [(bool) $member->notification_by_redirection, (bool) $member->notification_by_email, (bool) $member->notification_by_sms]);
        $this->actingAs($this->userWith('members.view', 'members.edit'))->getJson("/app/v1/members/{$member->id}/notification-settings/edit")->assertForbidden();
    }

    public function test_the_application_of_several_is_marked_at_once(): void
    {
        $first = $this->affiliationOf($this->member(['type' => self::REGULAR, 'registration' => false], $this->operator));
        $second = $this->affiliationOf($this->member(['type' => Affiliation::FORMER, 'registration' => false], $this->operator));
        $ids = "{$first->id},{$second->id}";

        $this->actingAs($this->userWith('members.view', 'members.registration.edit'))->getJson("/app/v1/registrations/edit?affiliations={$ids}")->assertOk();
        $this->putJson("/app/v1/registrations?affiliations={$ids}", ['registration' => '1'])->assertOk()->assertJsonPath('meta.message', 'Přihláška byla upravena. Počet: 2.');
        $this->assertSame([true, true], [$first->refresh()->registration, $second->refresh()->registration]);

        $this->actingAs($this->userWith('members.view'))->putJson("/app/v1/registrations?affiliations={$ids}", ['registration' => '0'])->assertForbidden();
    }

    public function test_the_sequence_and_its_number_stand_side_by_side_in_every_form(): void
    {
        $member = $this->payingMember($this->operator);
        $sequence = static fn (int $operator): Sequence => Sequence::factory()->createOne(['operator_id' => $operator, 'type' => SequenceKind::Member]);
        $sequence($this->operator->id);
        $this->actingAs($this->userWith(...self::APPROVING, ...['members.type.edit', 'members.entrance_date.edit']));

        $this->assertPaired('members/create');
        $this->assertPaired("members/{$member->id}/edit");

        $firm = $this->newOperator('Firma');
        $sequence($firm->id);
        $this->assertPaired("members/create?operator={$firm->id}");
        $this->assertPaired("members/{$member->id}/affiliations/create?operator={$firm->id}");
    }

    public function test_a_member_is_affiliated_with_another_operator(): void
    {
        $member = $this->payingMember($this->operator);
        $firm = $this->newOperator('Firma');
        $clerk = $this->userWith(...self::APPROVING);

        $form = $this->actingAs($clerk)->getJson("/app/v1/members/{$member->id}/affiliations/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());

        $answer = $this->postJson("/app/v1/members/{$member->id}/affiliations?operator={$firm->id}", ['kind' => 'member', 'type' => self::REGULAR, 'entrance_date' => '2026-06-20', 'entrance_fee' => 0, 'generate_variable_symbol' => true]);
        $answer->assertCreated();
        $added = $member->affiliations()->where('operator_id', $firm->id)->firstOrFail();
        $this->assertNotNull($added->creditAccount()->first());
        $this->postJson("/app/v1/members/{$member->id}/affiliations?operator={$firm->id}", ['type' => self::REGULAR, 'entrance_date' => '2026-06-20'])->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_an_applicant_is_accepted_before_they_are_affiliated_with_another_operator(): void
    {
        $affiliation = $this->applicant();
        $member = Member::query()->findOrFail($affiliation->member_id);
        $firm = $this->newOperator('Firma');
        $clerk = $this->userWith(...self::APPROVING);
        $values = ['kind' => 'customer', 'type' => self::REGULAR, 'entrance_date' => '2026-06-20'];

        $this->actingAs($clerk)->getJson("/app/v1/members/{$member->id}/affiliations/create")->assertForbidden();
        $this->postJson("/app/v1/members/{$member->id}/affiliations?operator={$firm->id}", $values)->assertForbidden();
        $this->getJson("/app/v1/members/{$member->id}")->assertOk()->assertJsonMissing(['name' => 'add_affiliation']);

        $draft = new Affiliation(['kind' => AffiliationKind::Customer, 'operator_id' => $firm->id]);

        try {
            app(AddAffiliation::class)->handle($member, $draft, $values, null, $clerk);
            $this->fail('An applicant was affiliated.');
        } catch (Conflict $conflict) {
            $this->assertSame(__('memberships.messages.still_applicant'), $conflict->getMessage());
            $this->assertSame(1, $member->affiliations()->count());
        }
    }

    public function test_the_history_tells_of_the_member_and_of_the_membership(): void
    {
        $member = $this->payingMember($this->operator);
        $this->end($this->affiliationOf($member), '2026-06-30')->assertOk();
        $member->update(['name' => 'Nové jméno']);

        $answer = $this->actingAs($this->userWith('members.view', 'members.leaving_date.view', 'logs.view'))->getJson("/app/v1/members/{$member->id}/activities")->assertOk();
        ContractSchema::assertMatches('app/memberActivities', (string) $answer->getContent());

        $this->assertStringContainsString('Datum vystoupení', (string) json_encode($answer->json('data'), JSON_UNESCAPED_UNICODE));
        $this->actingAs($this->userWith('members.view'))->getJson("/app/v1/members/{$member->id}/activities")->assertForbidden();
    }

    public function test_an_archived_applicant_is_deleted_for_good_unless_something_holds_them(): void
    {
        $archivist = $this->userWith('members.view', 'members.view_archived', 'members.delete_permanently');
        $member = Member::query()->findOrFail($this->applicant()->member_id);
        $user = $member->mainUser()->firstOrFail();
        $device = Device::factory()->createOne(['user_id' => $user->id]);
        $user->contacts()->attach($contact = Contact::factory()->createOne());
        $member->delete();
        $user->delete();

        $this->actingAs($archivist)->deleteJson("/app/v1/members/{$member->id}/permanently")->assertConflict();
        $this->assertModelExists($member);

        $device->forceDelete();
        $this->deleteJson("/app/v1/members/{$member->id}/permanently")->assertOk();
        $this->assertModelMissing($member);
        $this->assertModelMissing($user);
        $this->assertModelMissing($contact);
    }

    /** What another tenant has of them holds them too, without being named. */
    public function test_a_member_with_a_ticket_in_another_tenant_is_not_deleted_for_good(): void
    {
        $member = Member::query()->findOrFail($this->applicant()->member_id);
        $firm = Tenant::factory()->createOne(['slug' => 'firma']);
        $author = User::factory()->createOne();
        app(Tenancy::class)->within($firm, static fn () => Ticket::factory()->createOne(['member_id' => $member->id, 'user_id' => $author->id]));
        $member->delete();

        $this->actingAs($this->userWith('members.view', 'members.view_archived', 'members.delete_permanently'))
            ->deleteJson("/app/v1/members/{$member->id}/permanently")->assertConflict()
            ->assertJsonPath('message', 'Člena nejde trvale smazat, protože k němu patří: záznamy v jiné organizaci.');
        $this->assertModelExists($member);
    }

    public function test_the_page_offers_what_may_be_done_with_the_membership(): void
    {
        $clerk = $this->clerk();
        $names = fn (Affiliation $affiliation): mixed => $this->actingAs($clerk)->getJson("/app/v1/members/{$affiliation->member_id}")->assertOk()->json('data.affiliations.0.actions');

        $this->assertSame(['approve', 'refuse'], $names($this->applicant()));
        $this->assertSame(['end'], $names($this->affiliationOf($this->payingMember($this->operator))));
        $this->assertSame(['end', 'restore'], $names($this->affiliationOf($this->member(['type' => self::REGULAR, 'leaving_date' => '2026-07-31'], $this->operator))));
        $this->assertSame(['restore'], $names($this->affiliationOf($this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2026-01-31'], $this->operator))));
    }

    public function test_what_a_customer_ends_and_restores_is_called_a_relation(): void
    {
        $customer = $this->affiliationOf($this->payingMember($this->operator));
        $customer->update(['kind' => AffiliationKind::Customer]);
        $as = $this->actingAs($this->clerk());

        $as->getJson("/app/v1/members/{$customer->member_id}?lang=cs")->assertJsonPath('data.affiliations.0.actions', ['end_relation'])
            ->assertJsonPath('meta.affiliation_actions.0.label', 'Ukončit vztah');
        $form = (string) json_encode($as->getJson("/app/v1/affiliations/{$customer->id}/termination/create?lang=cs")->assertOk()->json(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Poslední den vztahu', $form);
        $this->assertStringNotContainsString('členství', $form);

        $as->postJson("/app/v1/affiliations/{$customer->id}/termination?lang=cs", ['leaving_date' => '1990-01-01'])
            ->assertJsonPath('errors.leaving_date.0', 'Vztah nemůže skončit dřív, než začal.');
        $as->postJson("/app/v1/affiliations/{$customer->id}/termination?lang=cs", ['leaving_date' => '2026-12-31'])->assertOk()
            ->assertJsonPath('meta.message', fn (mixed $said): bool => is_string($said) && str_starts_with($said, 'Posledním dnem vztahu bude'));
        $as->getJson("/app/v1/members/{$customer->member_id}")->assertJsonPath('data.affiliations.0.actions', ['end_relation', 'restore_relation']);
        $form = (string) json_encode($as->getJson("/app/v1/affiliations/{$customer->id}/reinstatement/create?lang=cs")->assertOk()->json(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('lenství', $form);
        $as->postJson("/app/v1/affiliations/{$customer->id}/reinstatement?lang=cs", [])->assertOk()->assertJsonPath('meta.message', 'Vztah byl obnoven.');
    }

    public function test_the_listing_of_applicants_offers_to_approve_the_picked(): void
    {
        $applicant = $this->applicant();

        $answer = $this->actingAs($this->clerk())->getJson('/app/v1/members/applicants')->assertOk();
        ContractSchema::assertMatches('app/applicants', (string) $answer->getContent());
        $answer->assertJsonPath('data.0.affiliation_id', $applicant->id)
            ->assertJsonPath('data.0.actions', ['show', 'approve', 'refuse', 'approve_selected', 'mark_registration']);
        $selected = collect((array) $answer->json('meta.actions'))->firstWhere('name', 'approve_selected');
        $this->assertSame(['selection', 'affiliation_id', 'approvals/create?affiliations={selected}'], [
            data_get($selected, 'scope'), data_get($selected, 'selects'), data_get($selected, 'uri'),
        ]);
    }

    private function night(): void
    {
        $this->assertSame(0, Artisan::call('freenetis:memberships:end'));
    }

    /** @param  array<string, mixed>  $attributes */
    private function applicant(array $attributes = [], bool $locked = false): Affiliation
    {
        $member = $this->withMainUser($this->member([
            'type' => Affiliation::APPLICANT, 'entrance_date' => null, 'entrance_fee' => 0, 'registration' => false, 'locked' => $locked, ...$attributes,
        ], $this->operator));

        return $this->affiliationOf($member);
    }

    private function withMainUser(Member $member): Member
    {
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        return $member;
    }

    private function payingMemberWithoutAccount(): Member
    {
        return $this->member(['type' => self::REGULAR, 'entrance_date' => '2026-06-16'], $this->operator);
    }

    private function clerk(): User
    {
        return $this->userWith(...self::APPROVING);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return TestResponse<Response>
     */
    private function approve(Affiliation $applicant, array $input, ?string $agreed = null): TestResponse
    {
        return $this->actingAs($this->clerk())->postJson("/app/v1/affiliations/{$applicant->id}/approval", $input, $agreed === null ? [] : ['X-Confirm' => $agreed]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return TestResponse<Response>
     */
    private function bulk(string $ids, array $input, ?string $agreed = null): TestResponse
    {
        return $this->actingAs($this->clerk())->postJson('/app/v1/approvals?affiliations='.urlencode($ids), $input, $agreed === null ? [] : ['X-Confirm' => $agreed]);
    }

    /** @return TestResponse<Response> */
    private function end(Affiliation $affiliation, string $day, ?string $agreed = null): TestResponse
    {
        return $this->actingAs($this->clerk())->postJson("/app/v1/affiliations/{$affiliation->id}/termination", ['leaving_date' => $day], $agreed === null ? [] : ['X-Confirm' => $agreed]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return TestResponse<Response>
     */
    private function restore(Affiliation $affiliation, array $input, ?string $agreed = null): TestResponse
    {
        return $this->actingAs($this->clerk())->postJson("/app/v1/affiliations/{$affiliation->id}/reinstatement", $input, $agreed === null ? [] : ['X-Confirm' => $agreed]);
    }

    /** @param  TestResponse<Response>  $answer */
    private function tokenOf(TestResponse $answer): string
    {
        $token = $answer->assertConflict()->json('confirm.token');
        $this->assertIsString($token);

        return $token;
    }

    /** Fields of one column fill rows of two, and one as wide as its group starts a row of its own. */
    private function assertPaired(string $form): void
    {
        /** @var list<array{fields: list<array{name: string, span: int|string}>}> $groups */
        $groups = $this->getJson("/app/v1/{$form}")->assertOk()->json('meta.groups');
        $found = false;

        foreach ($groups as $group) {
            $column = 0;

            foreach ($group['fields'] as $index => $field) {
                if (str_ends_with($field['name'], 'sequence_id')) {
                    $found = true;
                    $this->assertSame(0, $column, $form);
                    $this->assertStringEndsWith('sequence_number', $group['fields'][$index + 1]['name'] ?? '');
                }

                $column = $field['span'] === 'full' ? 0 : ($column + 1) % 2;
            }
        }

        $this->assertTrue($found, "{$form} has no sequence.");
    }
}
