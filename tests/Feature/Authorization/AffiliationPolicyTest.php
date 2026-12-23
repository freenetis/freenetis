<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Affiliation;
use App\Models\Operator;
use App\Models\User;
use App\Policies\AffiliationPolicy;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Tests\Support\MakesMembers;
use Tests\Support\MembersInStates;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** What a reader may see and do with one membership and its money. */
class AffiliationPolicyTest extends TestCase
{
    use MakesMembers;
    use MembersInStates;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array APPROVING = ['members.edit', 'members.new', 'members.entrance_date.edit', 'accounts.transfers.new'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Module::cases() as $module) {
            app(Settings::class)->set($module->setting(), true);
        }

        app(Settings::class)->set('self_registration_enable_approval_without_registration', false);
        app(Settings::class)->set('self_registration_enable_additional_payment', true);
    }

    #[DataProvider('pairs')]
    public function test_a_right_to_all_reaches_a_stranger_and_a_right_to_own_only_ones_own(
        string $ability,
        string $all,
        string $state = 'regular',
    ): void {
        $own = $this->affiliationIn($state);
        $foreign = $this->affiliationIn($state);

        $this->assertTrue($this->userWith($all)->can($ability, $foreign), 'The right to all does not reach a stranger.');

        $owner = $this->readerOf($own, $all.'.own');
        $this->assertTrue($owner->can($ability, $own), 'The right to own does not reach one\'s own member.');
        $this->assertFalse($owner->can($ability, $foreign), 'The right to own reaches a stranger.');

        $this->assertFalse($this->readerOf($own, 'sms.edit')->can($ability, $own), 'No right is needed.');
    }

    /** @return array<string, array{0: string, 1: string, 2?: string}> */
    public static function pairs(): array
    {
        return [
            'viewEntranceDate' => ['viewEntranceDate', 'members.entrance_date.view'],
            'viewLeavingDate' => ['viewLeavingDate', 'members.leaving_date.view'],
            'viewMembershipTransfers' => ['viewMembershipTransfers', 'membership_transfers.membership_transfer.view'],
            'viewRegistrationExport' => ['viewRegistrationExport', 'members.registration_export.view'],
            'viewTransfers' => ['viewTransfers', 'accounts.transfers.view', 'with an account'],
            'usePaymentCalculator' => ['usePaymentCalculator', 'accounts.transfers.view', 'with an account'],
            'createAccountComment' => ['createAccountComment', 'members.comment.view', 'with an account'],
            'viewFees' => ['viewFees', 'members.fees.view'],
            'manageVariableSymbols' => ['manageVariableSymbols', 'variable_symbols.view'],
            'restoreMembership' => ['restoreMembership', 'members.edit', 'former'],
            'newMembershipTransfer' => ['newMembershipTransfer', 'membership_transfers.membership_transfer.new', 'former'],
            'editMembershipTransfer' => [
                'editMembershipTransfer', 'membership_transfers.membership_transfer.edit', 'former, transferred',
            ],
            'deleteMembershipTransfer' => [
                'deleteMembershipTransfer', 'membership_transfers.membership_transfer.delete', 'former, transferred',
            ],
            'assignSymbol' => ['assignSymbol', 'variable_symbols.edit'],
            'newMembershipInterrupt' => ['newMembershipInterrupt', 'members.membership_interrupts.new'],
            'viewAccount' => ['viewAccount', 'members.view'],
        ];
    }

    /** A field of the edit takes the right to edit the member too, and never opens on who has left. */
    #[DataProvider('fields')]
    public function test_a_field_of_the_edit(string $ability, string $right, bool $ofApplicant): void
    {
        app(Settings::class)->set('member_sequence_numbers_enabled', true);
        $own = $this->affiliationIn('regular');
        $all = $this->userWith('members.edit', $right);

        $this->assertTrue($all->can($ability, $own));
        $this->assertTrue($all->can('update', $own));
        $this->assertFalse($this->userWith($right)->can($ability, $own));
        $this->assertFalse($this->userWith('members.edit')->can($ability, $own));
        $this->assertFalse($this->userWith('members.edit')->can('update', $own));

        $owner = $this->readerOf($own, 'members.edit.own', "{$right}.own");
        $this->assertTrue($owner->can($ability, $own));
        $this->assertFalse($owner->can($ability, $this->affiliationIn('regular')));

        $this->assertSame($ofApplicant, $all->can($ability, $this->affiliationIn('applicant')));
        $this->assertFalse($all->can($ability, $this->affiliationIn('former')));
    }

    /** @return array<string, array{string, string, bool}> */
    public static function fields(): array
    {
        return [
            'editType' => ['editType', 'members.type.edit', false],
            'editSequence' => ['editSequence', 'members.type.edit', false],
            'editEntranceDate' => ['editEntranceDate', 'members.entrance_date.edit', false],
            'editEntranceFee' => ['editEntranceFee', 'members.en_fee.edit', true],
            'editInstalment' => ['editInstalment', 'members.debit.edit', true],
            'editRegistration' => ['editRegistration', 'members.registration.edit', true],
        ];
    }

    /** Who approves an applicant numbers them, though nobody edits the number of an applicant. */
    public function test_the_next_number_is_offered_to_who_edits_it_or_approves_with_it(): void
    {
        foreach (['member_sequence_numbers_enabled', 'self_registration_enable_approval_without_registration'] as $setting) {
            app(Settings::class)->set($setting, true);
        }

        $editor = $this->userWith('members.edit', 'members.type.edit');
        $clerk = $this->userWith(...self::APPROVING);

        $this->assertSame([true, false], [$editor->can('readNextSequenceNumber', $this->affiliationIn('regular')), $editor->can('readNextSequenceNumber', $this->affiliationIn('applicant'))]);
        $this->assertSame([false, true], [$clerk->can('readNextSequenceNumber', $this->affiliationIn('regular')), $clerk->can('readNextSequenceNumber', $this->affiliationIn('applicant'))]);

        app(Settings::class)->set('member_sequence_numbers_enabled', false);
        $this->assertFalse($clerk->can('readNextSequenceNumber', $this->affiliationIn('applicant')));
    }

    public function test_the_number_is_edited_only_where_numbers_are_used(): void
    {
        app(Settings::class)->set('member_sequence_numbers_enabled', false);

        $this->assertFalse($this->userWith('members.edit', 'members.type.edit')->can('editSequence', $this->affiliationIn('regular')));
    }

    /** The old version ends a membership without asking whose it is, so the right to one's own is not enough. */
    public function test_ending_a_membership_takes_the_plain_right(): void
    {
        $own = $this->affiliationIn('regular');

        $this->assertTrue($this->userWith('members.edit')->can('endMembership', $own));
        $this->assertFalse($this->readerOf($own, 'members.edit.own')->can('endMembership', $own));
    }

    /**
     * What the state of the membership decides, asked by a reader who holds every right the method could ask for.
     *
     * @param  list<string>  $permissions
     */
    #[DataProvider('states')]
    public function test_the_state_of_the_membership_decides(string $ability, array $permissions, string $state, bool $allowed): void
    {
        $answer = Gate::forUser($this->userWith(...$permissions))->inspect($ability, $this->affiliationIn($state));

        $this->assertSame($allowed, $answer->allowed(), "{$ability} of a member {$state}");
    }

    /** @return array<string, array{string, list<string>, string, bool}> */
    public static function states(): array
    {
        $rules = [
            ['viewRegistrationExport', 'members.registration_export.view', ['regular' => true, 'applicant' => true, 'former' => true]],
            ['viewAccount', 'members.view', ['regular' => true, 'applicant' => true]],
            ['viewTransfers', 'accounts.transfers.view', [
                'with an account' => true, 'regular' => false,
            ]],
            // An applicant pays no fees for the calculator to reckon with, yet their account takes a comment.
            ['usePaymentCalculator', 'accounts.transfers.view', [
                'with an account' => true, 'former with an account' => true, 'applicant with an account' => false,
                'regular' => false,
            ]],
            ['createAccountComment', 'members.comment.view', [
                'with an account' => true, 'applicant with an account' => true, 'regular' => false,
            ]],
            // Only a membership that exists and has not ended can be ended, and not twice.
            ['endMembership', 'members.edit', [
                'regular' => true, 'leaving' => true, 'interrupted' => true,
                'interrupted, ending with the interrupt' => false,
                'former' => false, 'applicant' => false,
            ]],
            ['restoreMembership', 'members.edit', [
                'former' => true, 'leaving' => true, 'regular' => false, 'applicant with an end' => false,
            ]],
            // A membership is transferred from a former member without debt, once.
            ['newMembershipTransfer', 'membership_transfers.membership_transfer.new', [
                'former' => true, 'former, in credit' => true, 'former, in debt' => false, 'former, transferred' => false,
                'regular' => false, 'leaving' => false, 'applicant' => false,
            ]],
            ['editMembershipTransfer', 'membership_transfers.membership_transfer.edit', [
                'former, transferred' => true, 'former' => false, 'former, in debt, transferred' => false,
                'leaving, transferred' => false,
            ]],
            ['deleteMembershipTransfer', 'membership_transfers.membership_transfer.delete', [
                'former, transferred' => true, 'former' => false, 'former, in debt, transferred' => false,
                'leaving, transferred' => false,
            ]],
            // An applicant is approved once they filed the application.
            ['approveApplicant', self::APPROVING, [
                'applicant who applied' => true, 'applicant' => false, 'regular who applied' => false, 'former' => false,
            ]],
            ['chargeAdditionalPayment', self::APPROVING, ['applicant who applied' => true, 'regular who applied' => false]],
            ['refuseApplicant', 'members.delete', ['applicant' => true, 'regular' => false, 'former' => false]],
            ['markRegistration', 'members.registration.edit', ['applicant' => true, 'regular' => true, 'former' => true]],
        ];

        $cases = [];

        foreach ($rules as [$ability, $permission, $states]) {
            foreach ($states as $state => $allowed) {
                $cases["{$ability}: {$state}"] = [$ability, (array) $permission, $state, $allowed];
            }
        }

        return $cases;
    }

    public function test_approving_takes_every_right_the_old_version_asks(): void
    {
        $applicant = $this->affiliationIn('applicant who applied');

        foreach (self::APPROVING as $missing) {
            $this->assertFalse($this->userWith(...array_diff(self::APPROVING, [$missing]))->can('approveApplicant', $applicant), $missing);
        }

        app(Settings::class)->set('self_registration_enable_approval_without_registration', true);
        $this->assertTrue($this->userWith(...self::APPROVING)->can('approveApplicant', $this->affiliationIn('applicant')));
    }

    /** The symbols of several are generated, so without a generator there is nothing to give them. */
    public function test_several_at_once_need_more_rights_and_a_generator_where_money_is_kept(): void
    {
        $applicant = $this->affiliationIn('applicant who applied');
        $clerk = $this->userWith(...self::APPROVING, ...['variable_symbols.edit', 'members.qos_ceil.edit', 'members.qos_rate.edit']);

        app(Settings::class)->set('variable_key_generator_id', '');
        $this->assertFalse($clerk->can('approveAmongOthers', $applicant));

        app(Settings::class)->set('variable_key_generator_id', 'member_id');
        $this->assertTrue($clerk->can('approveAmongOthers', $applicant));
        $this->assertTrue($clerk->can('approveSeveral', Affiliation::class));
        $this->assertFalse($this->userWith(...self::APPROVING)->can('approveAmongOthers', $applicant));
        $this->assertFalse($this->userWith(...self::APPROVING)->can('approveSeveral', Affiliation::class));

        app(Settings::class)->set('variable_key_generator_id', '');
        app(Settings::class)->set(Module::Finance->setting(), false);
        $this->assertTrue($clerk->can('approveAmongOthers', $applicant));
    }

    public function test_the_type_of_who_comes_back_is_chosen_by_who_may_change_types(): void
    {
        $former = $this->affiliationIn('former');

        $this->assertTrue($this->userWith('members.edit', 'members.type.edit')->can('chooseRestoredType', $former));
        $this->assertFalse($this->userWith('members.edit')->can('chooseRestoredType', $former));
        $this->assertFalse($this->userWith('members.type.edit')->can('chooseRestoredType', $former));
        $this->assertFalse($this->userWith('members.edit', 'members.type.edit')->can('chooseRestoredType', $this->affiliationIn('leaving')));
    }

    public function test_the_history_is_read_by_who_reads_the_audit_log(): void
    {
        $own = $this->affiliationIn('regular');

        $this->assertTrue($this->userWith('members.view', 'logs.view')->can('viewHistory', $own));
        $this->assertFalse($this->userWith('members.view')->can('viewHistory', $own));
        $this->assertFalse($this->userWith('logs.view')->can('viewHistory', $own));
    }

    /** What one operator ended does not end what the member has with another. */
    public function test_each_affiliation_of_a_member_answers_for_itself(): void
    {
        $member = $this->memberIn('former');
        $left = $this->affiliationOf($member);
        $active = $this->affiliate($member, ['type' => null], Operator::factory()->createOne());
        $admin = $this->userWith('members.edit');

        $this->assertTrue($admin->can('endMembership', $active));
        $this->assertFalse($admin->can('restoreMembership', $active));
        $this->assertFalse($admin->can('endMembership', $left));
        $this->assertTrue($admin->can('restoreMembership', $left));
    }

    /** The old version answers a debt from the account, so the answer is the same whether or not the page loaded it. */
    public function test_the_debt_is_read_from_the_account_the_page_loaded_too(): void
    {
        $admin = $this->userWith('membership_transfers.membership_transfer.new');

        $indebted = $this->affiliationIn('former, in debt')->load('creditAccount');
        $clear = $this->affiliationIn('former')->load('creditAccount');

        $this->assertFalse($admin->can('newMembershipTransfer', $indebted));
        $this->assertTrue($admin->can('newMembershipTransfer', $clear));
    }

    /** The page loads the account with the member, so the gates that need one ask the database nothing more. */
    public function test_an_account_the_page_loaded_is_not_read_again(): void
    {
        $reader = $this->userWith('accounts.transfers.view', 'members.comment.view');
        $with = $this->affiliationIn('with an account')->load('creditAccount');
        $without = $this->affiliationIn('regular')->load('creditAccount');
        $reader->can('viewTransfers', $with);

        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        foreach (['viewTransfers', 'usePaymentCalculator', 'createAccountComment'] as $ability) {
            $this->assertTrue($reader->can($ability, $with), $ability);
            $this->assertFalse($reader->can($ability, $without), $ability);
        }

        $this->assertSame(0, $queries);
    }

    /**
     * A reader with the right is told the thing does not exist while its module is off; a reader without it is
     * refused and learns nothing about the modules.
     *
     * @param  list<string>  $permissions
     */
    #[DataProvider('modules')]
    public function test_a_module_that_is_off_answers_404_to_a_reader_with_the_right(
        string $ability,
        array $permissions,
        Module $module,
        string $state = 'regular',
    ): void {
        $affiliation = $this->affiliationIn($state);
        $allowed = $this->userWith(...$permissions);

        $this->assertTrue(Gate::forUser($allowed)->inspect($ability, $affiliation)->allowed());

        app(Settings::class)->set($module->setting(), false);

        $answer = Gate::forUser($allowed)->inspect($ability, $affiliation);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($this->userWith('sms.edit'))->inspect($ability, $affiliation);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @return array<string, array{0: string, 1: list<string>, 2: Module, 3?: string}> */
    public static function modules(): array
    {
        return [
            'editEntranceFee' => ['editEntranceFee', ['members.edit', 'members.en_fee.edit'], Module::Finance],
            'editInstalment' => ['editInstalment', ['members.edit', 'members.debit.edit'], Module::Finance],
            'viewAccount' => ['viewAccount', ['members.view'], Module::Finance],
            'viewTransfers' => ['viewTransfers', ['accounts.transfers.view'], Module::Finance, 'with an account'],
            'usePaymentCalculator' => ['usePaymentCalculator', ['accounts.transfers.view'], Module::Finance, 'with an account'],
            'createAccountComment' => ['createAccountComment', ['members.comment.view'], Module::Finance, 'with an account'],
            'viewFees' => ['viewFees', ['members.fees.view'], Module::Finance],
            'assignSymbol' => ['assignSymbol', ['variable_symbols.edit'], Module::Finance],
            'chargeAdditionalPayment' => ['chargeAdditionalPayment', self::APPROVING, Module::Finance, 'applicant who applied'],
            'newMembershipInterrupt' => ['newMembershipInterrupt', ['members.membership_interrupts.new'], Module::MembershipInterrupt],
        ];
    }

    /** The state is a plain refusal, so it does not tell a reader whether the module is on. */
    public function test_the_state_is_answered_before_the_module(): void
    {
        app(Settings::class)->set(Module::Finance->setting(), false);

        $answer = Gate::forUser($this->userWith('accounts.transfers.view'))->inspect('viewTransfers', $this->affiliationIn('regular'));

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** A method added to the Policy without a case here would be a rule nobody proved. */
    public function test_every_method_of_the_policy_has_a_case_here(): void
    {
        $covered = [
            'update',
            'viewHistory',
            'approveAmongOthers',
            'approveSeveral',
            'chooseRestoredType',
            'readNextSequenceNumber',
            ...array_column(self::fields(), 0),
            ...array_column(self::pairs(), 0),
            ...array_column(self::states(), 0),
            ...array_column(self::modules(), 0),
        ];

        $declared = [];

        foreach (new ReflectionClass(AffiliationPolicy::class)->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! $method->isConstructor()) {
                $declared[] = $method->name;
            }
        }

        $this->assertSame([], array_values(array_diff($declared, $covered)));
    }

    private function readerOf(Affiliation $affiliation, string ...$permissions): User
    {
        return $this->grant(User::factory()->createOne(['member_id' => $affiliation->member_id]), ...$permissions);
    }

    private function affiliationIn(string $state): Affiliation
    {
        return $this->affiliationOf($this->memberIn($state));
    }
}
