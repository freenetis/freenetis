<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Affiliation;
use App\Models\Enums\UserKind;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\Operator;
use App\Models\User;
use App\Policies\MemberPolicy;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Tests\Support\MakesMembers;
use Tests\Support\MembersInStates;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * Everything a reader may see and do with a member is decided here: the
 * permission, whether the member is the reader's own, the state of the
 * member and the module the thing belongs to.
 */
class MemberPolicyTest extends TestCase
{
    use MakesMembers;
    use MembersInStates;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Module::cases() as $module) {
            app(Settings::class)->set($module->setting(), true);
        }
    }

    public function test_a_user_with_rights_to_all_records_may_edit_a_stranger(): void
    {
        $this->assertTrue($this->userWith('members.edit', 'members.name.edit')->can('update', $this->member()));
    }

    public function test_a_user_with_rights_to_own_records_may_edit_their_own_and_no_other(): void
    {
        $user = $this->readerOf($own = $this->member(), 'members.edit.own', 'members.name.edit.own');

        $this->assertTrue($user->can('update', $own));
        $this->assertFalse($user->can('update', $this->member()));
    }

    /** The right to edit the member alone leaves a form with no field. */
    public function test_a_member_is_edited_only_by_who_may_edit_some_field_of_theirs(): void
    {
        $this->assertFalse($this->userWith('members.edit')->can('update', $this->member()));
        $this->assertFalse($this->userWith('members.name.edit')->can('update', $this->member()));
        $this->assertTrue($this->userWith('members.edit', 'members.user_id.edit')->can('update', $this->member()));
    }

    /** An operator was founded where a member entered, and is not locked out. */
    public function test_an_operator_has_the_date_it_was_founded_and_no_lock(): void
    {
        $user = $this->userWith('members.edit', 'members.entrance_date.edit', 'members.locked.edit', 'members.user_id.edit');

        $this->assertTrue($user->can('editFoundedOn', $this->association()));
        $this->assertFalse($user->can('editLocked', $this->association()));
        $this->assertFalse($user->can('editFoundedOn', $this->member()));
        $this->assertTrue($user->can('editLocked', $this->member()));
        $this->assertTrue($user->can('editAddedBy', $this->member()));
        $this->assertFalse($user->can('editAddedBy', $this->member(['type' => Affiliation::FORMER])));
    }

    public function test_a_user_without_the_permission_may_not_edit_even_their_own(): void
    {
        $user = $this->readerOf($own = $this->member(), 'members.view');

        $this->assertFalse($user->can('update', $own));
    }

    public function test_only_rights_to_all_records_may_delete_one(): void
    {
        $own = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2010-01-01']);
        $owner = $this->readerOf($own, 'members.edit', 'members.edit.own');

        $this->assertFalse($owner->can('delete', $own));
        $this->assertTrue($this->userWith('members.delete')->can('delete', $own));
    }

    /** The old version deletes only a former member who left at least as long ago as its setting says. */
    #[DataProvider('membersToDelete')]
    public function test_only_a_member_who_left_long_enough_ago_is_deleted(?int $type, ?string $left, int $limit, bool $allowed): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        app(Settings::class)->set('member_former_limit_years', $limit);
        $member = $this->member(['type' => $type, 'leaving_date' => $left]);

        $this->assertSame($allowed, $this->userWith('members.delete')->can('delete', $member));
    }

    /** @return array<string, array{int|null, string|null, int, bool}> */
    public static function membersToDelete(): array
    {
        return [
            'former for longer than the limit' => [Affiliation::FORMER, '2015-01-01', 5, true],
            'former since the very day of the limit' => [Affiliation::FORMER, '2021-06-15', 5, true],
            'former since a day after it' => [Affiliation::FORMER, '2021-06-16', 5, false],
            'former only lately' => [Affiliation::FORMER, '2026-01-01', 5, false],
            'the limit is read from the settings' => [Affiliation::FORMER, '2021-06-16', 4, true],
            'a longer limit keeps the member' => [Affiliation::FORMER, '2015-01-01', 20, false],
            'former with no leaving date, as the old comparison takes it' => [Affiliation::FORMER, null, 5, true],
            'a regular member who left long ago' => [null, '2015-01-01', 5, false],
            'a regular member' => [null, null, 5, false],
            'an applicant' => [Affiliation::APPLICANT, '2015-01-01', 5, false],
        ];
    }

    /** One still with somebody, or gone only lately from one of them, is no former member yet. */
    #[DataProvider('membersOfSeveral')]
    public function test_a_member_of_several_operators_is_deleted_once_they_left_the_last_one_long_ago(?int $type, ?string $left, bool $allowed): void
    {
        $member = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2010-01-01']);
        $this->affiliate($member, ['type' => $type, 'leaving_date' => $left], Operator::factory()->createOne());

        $this->assertSame($allowed, $this->userWith('members.delete')->can('delete', $member));
        $this->assertSame($type !== Affiliation::FORMER, $this->userWith('members.edit', 'members.name.edit')->can('update', $member));
    }

    /** @return array<string, array{int|null, string|null, bool}> */
    public static function membersOfSeveral(): array
    {
        return [
            'left both long ago' => [Affiliation::FORMER, '2011-01-01', true],
            'left the other lately' => [Affiliation::FORMER, now()->subMonth()->toDateString(), false],
            'still with the other' => [null, null, false],
            'only applying to the other' => [Affiliation::APPLICANT, null, false],
        ];
    }

    /** One affiliated with nobody has nothing to lose, the subject of an operator would take its accounts along. */
    public function test_a_member_of_nobody_is_deleted_and_an_operator_never(): void
    {
        $admin = $this->userWith('members.delete');

        $this->assertTrue($admin->can('delete', Member::factory()->createOne()));
        $this->assertFalse($admin->can('delete', $this->association()));

        $firm = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2010-01-01']);
        Operator::factory()->createOne(['member_id' => $firm->id]);
        $this->assertFalse($admin->can('delete', $firm->refresh()));
    }

    /** Being an operator takes no function from the subject, even from one that once left another operator. */
    public function test_an_operator_that_left_another_one_is_not_former(): void
    {
        $firm = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2010-01-01']);
        $this->assertTrue($firm->isFormer());
        $this->assertContains($firm->id, Member::query()->formerPastLimit(5)->pluck('id'));

        Operator::factory()->createOne(['member_id' => $firm->id]);

        $this->assertFalse($firm->refresh()->isFormer());
        $this->assertNotContains($firm->id, Member::query()->formerPastLimit(5)->pluck('id'));
        $this->assertTrue($this->userWith('members.edit', 'members.name.edit')->can('update', $firm));
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('rightsWithoutAMember')]
    public function test_a_question_without_a_member_asks_only_for_the_permission(string $ability, array $permissions): void
    {
        $this->assertTrue($this->userWith(...$permissions)->can($ability, Member::class));
        $this->assertFalse($this->userWith('users.view')->can($ability, Member::class));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rightsWithoutAMember(): array
    {
        return [
            'viewAny' => ['viewAny', ['members.view']],
            'create' => ['create', ['members.new']],
            'deleteAny' => ['deleteAny', ['members.delete']],
            'createOrganizationIdentifier' => ['createOrganizationIdentifier', ['members.new', 'members.organization_id.new']],
            'createVatOrganizationIdentifier' => ['createVatOrganizationIdentifier', ['members.new', 'members.vat_organization_identifier.new']],
            'createRegistration' => ['createRegistration', ['members.new', 'members.registration.edit']],
            'lookUpSubject while adding' => ['lookUpSubject', ['members.new']],
            'lookUpSubject while editing' => ['lookUpSubject', ['members.edit', 'members.organization_id.edit']],
            'lookUpSubject for oneself' => ['lookUpSubject', ['members.edit.own', 'members.organization_id.edit.own']],
            'viewAnyEntranceDate' => ['viewAnyEntranceDate', ['members.entrance_date.view']],
            'viewAnyLeavingDate' => ['viewAnyLeavingDate', ['members.leaving_date.view']],
            'viewAnyComment' => ['viewAnyComment', ['members.comment.view']],
            'viewOrganizationIdentifier' => ['viewOrganizationIdentifier', ['members.organization_id.view']],
            'viewVatOrganizationIdentifier' => ['viewVatOrganizationIdentifier', ['members.vat_organization_identifier.view']],
            'createTransfers' => ['createTransfers', ['accounts.transfers.new']],
            'editAnyAddress' => ['editAnyAddress', ['members.edit.own', 'members.address.edit.own']],
            'editAnyAddedBy' => ['editAnyAddedBy', ['members.edit', 'members.user_id.edit']],
        ];
    }

    /**
     * The right to every record reaches a stranger; the right to one's own
     * reaches one's own member and no other; neither means no.
     *
     * @param  list<string>  $beside  what the method asks for beside the pair
     */
    #[DataProvider('pairs')]
    public function test_a_right_to_all_reaches_a_stranger_and_a_right_to_own_only_ones_own(
        string $ability,
        string $all,
        string $state = 'regular',
        array $beside = [],
    ): void {
        $own = $this->memberIn($state);
        $foreign = $this->memberIn($state);

        $this->assertTrue($this->userWith($all, ...$beside)->can($ability, $foreign), 'The right to all does not reach a stranger.');

        $owner = $this->readerOf($own, $all.'.own', ...$beside);
        $this->assertTrue($owner->can($ability, $own), 'The right to own does not reach one\'s own member.');
        $this->assertFalse($owner->can($ability, $foreign), 'The right to own reaches a stranger.');

        $this->assertFalse($this->readerOf($own, 'sms.edit', ...$beside)->can($ability, $own), 'No right is needed.');
    }

    /** @return array<string, array{0: string, 1: string, 2?: string, 3?: list<string>}> */
    public static function pairs(): array
    {
        return [
            'view' => ['view', 'members.view'],
            'update' => ['update', 'members.edit', 'regular', ['members.name.edit', 'members.name.edit.own']],
            'editName' => ['editName', 'members.name.edit', 'regular', ['members.edit']],
            'editAddress' => ['editAddress', 'members.address.edit', 'regular', ['members.edit']],
            'editOrganizationIdentifier' => ['editOrganizationIdentifier', 'members.organization_id.edit', 'regular', ['members.edit']],
            'editVatOrganizationIdentifier' => ['editVatOrganizationIdentifier', 'members.vat_organization_identifier.edit', 'regular', ['members.edit']],
            'editLocked' => ['editLocked', 'members.locked.edit', 'regular', ['members.edit']],
            'editComment' => ['editComment', 'members.comment.edit', 'regular', ['members.edit']],
            'viewComment' => ['viewComment', 'members.comment.view'],
            'viewFoundedOn' => ['viewFoundedOn', 'members.entrance_date.view'],
            'viewApplicationPassword' => ['viewApplicationPassword', 'users.application_password.view'],
            'viewUserComment' => ['viewUserComment', 'users.comment.view'],
            'viewAllowedSubnets' => ['viewAllowedSubnets', 'allowed_subnets.allowed_subnet.view'],
            'viewRegistrationExport' => ['viewRegistrationExport', 'members.registration_export.view'],
            'viewUsers' => ['viewUsers', 'users.view'],
            'deleteUsers' => ['deleteUsers', 'users.delete'],
            'editMainUser' => ['editMainUser', 'users.edit'],
            'editPassword' => ['editPassword', 'users.password.edit'],
            'editApplicationPassword' => ['editApplicationPassword', 'users.application_password.edit'],
            'viewDevices' => ['viewDevices', 'devices.view'],
            'viewConnectionRequests' => ['viewConnectionRequests', 'connection_requests.request.view'],
            'viewWorks' => ['viewWorks', 'works.work.view'],
            'editWorks' => ['editWorks', 'works.work.edit'],
            'viewRequests' => ['viewRequests', 'requests.request.view'],
            // The parts of the page are read with the right to the member itself.
            'viewMembershipInterrupts' => ['viewMembershipInterrupts', 'members.view'],
            'viewIpAddresses' => ['viewIpAddresses', 'members.view'],
            'viewTickets' => ['viewTickets', 'members.view', 'regular', ['ticket_system.ticket.view']],
        ];
    }

    /**
     * The old version asks these without the member, so the right to one's
     * own records does not unlock them even on one's own page.
     *
     * @param  list<string>  $notEnough  rights that look close and are not asked
     */
    #[DataProvider('rightsAskedWithoutTheMember')]
    public function test_a_right_asked_without_the_member_is_the_plain_one(string $ability, string $permission, array $notEnough): void
    {
        $own = $this->member();

        $this->assertTrue($this->userWith($permission)->can($ability, $this->member()));
        $this->assertFalse($this->readerOf($own, ...$notEnough)->can($ability, $own));
    }

    /** @return array<string, array{string, string, list<string>}> */
    public static function rightsAskedWithoutTheMember(): array
    {
        return [
            'createNotification' => ['createNotification', 'notifications.member.new', ['notifications.member.new.own']],
            'viewWhitelists' => ['viewWhitelists', 'members_whitelists.whitelist.view', ['members_whitelists.whitelist.view.own']],
            'exportContacts' => ['exportContacts', 'members.view', ['members.view.own']],
            'editNotificationSettings' => ['editNotificationSettings', 'members.notification_settings.edit', ['members.edit']],
            'activateRedirection' => ['activateRedirection', 'redirect.new', ['redirect.delete']],
        ];
    }

    public function test_the_tickets_ask_for_the_member_and_for_tickets(): void
    {
        $member = $this->member();

        $this->assertTrue($this->userWith('members.view', 'ticket_system.ticket.view')->can('viewTickets', $member));
        $this->assertFalse($this->userWith('members.view')->can('viewTickets', $member));
        $this->assertFalse($this->userWith('ticket_system.ticket.view')->can('viewTickets', $member));
    }

    /**
     * What the state of the member decides, asked by a reader who holds
     * every right the method could ask for.
     *
     * @param  list<string>  $permissions
     */
    #[DataProvider('states')]
    public function test_the_state_of_the_member_decides(string $ability, array $permissions, string $state, bool $allowed): void
    {
        $answer = Gate::forUser($this->userWith(...$permissions))->inspect($ability, $this->memberIn($state));

        $this->assertSame($allowed, $answer->allowed(), "{$ability} of a member {$state}");
    }

    /** @return array<string, array{string, list<string>, string, bool}> */
    public static function states(): array
    {
        $rules = [
            // A former member is not edited.
            ['update', ['members.edit', 'members.name.edit'], ['regular' => true, 'applicant' => true, 'former' => false]],
            ['editMainUser', 'users.edit', ['regular' => true, 'former' => false]],
            ['editPassword', 'users.password.edit', ['regular' => true, 'former' => false]],
            ['editApplicationPassword', 'users.application_password.edit', ['regular' => true, 'former' => false]],
            // An applicant has no membership to interrupt and the association pays nothing.
            ['viewMembershipInterrupts', 'members.view', ['regular' => true, 'former' => true, 'applicant' => false]],
            ['viewAllowedSubnets', 'allowed_subnets.allowed_subnet.view', [
                'regular' => true, 'applicant' => true, 'former' => false, 'association' => false,
            ]],
            // The association is not a member these are offered for.
            ['createNotification', 'notifications.member.new', ['regular' => true, 'former' => true, 'association' => false]],
            ['viewWhitelists', 'members_whitelists.whitelist.view', ['regular' => true, 'former' => true, 'association' => false]],
            ['exportContacts', 'members.view', ['regular' => true, 'former' => true, 'association' => false]],
            ['viewRegistrationExport', 'members.registration_export.view', ['regular' => true, 'association' => false]],
            ['editNotificationSettings', 'members.notification_settings.edit', ['regular' => true, 'association' => false]],
            ['viewWorks', 'works.work.view', ['regular' => true, 'former' => true, 'association' => false]],
            ['viewRequests', 'requests.request.view', ['regular' => true, 'former' => true, 'association' => false]],
        ];

        $cases = [];

        foreach ($rules as [$ability, $permission, $states]) {
            foreach ($states as $state => $allowed) {
                $cases["{$ability}: {$state}"] = [$ability, (array) $permission, $state, $allowed];
            }
        }

        return $cases;
    }

    /** Adding and editing a user is the plain right, or the right over one's own member held by a main user. */
    #[DataProvider('usersOfAMember')]
    public function test_users_are_added_and_edited_by_the_plain_right_or_by_a_main_user_of_the_member(
        string $ability,
        string $permission,
    ): void {
        $own = $this->member();
        $foreign = $this->member();

        $admin = User::factory()->createOne(['member_id' => $own->id, 'type' => UserKind::Other]);
        $this->grant($admin, $permission);
        $this->assertTrue($admin->can($ability, $foreign), 'The plain right is enough whoever holds it.');

        $mainUser = $this->readerOf($own, $permission.'.own');
        $this->assertTrue($mainUser->can($ability, $own));
        $this->assertFalse($mainUser->can($ability, $foreign));

        $other = User::factory()->createOne(['member_id' => $own->id, 'type' => UserKind::Other]);
        $this->grant($other, $permission.'.own');
        $this->assertFalse($other->can($ability, $own), 'Another user of the member is not its main user.');

        $this->assertFalse($this->readerOf($own, 'members.view')->can($ability, $own));
    }

    /** @return array<string, array{string, string}> */
    public static function usersOfAMember(): array
    {
        return ['createUsers' => ['createUsers', 'users.new'], 'editUsers' => ['editUsers', 'users.edit']];
    }

    /** Favourite pages are one's own, so no permission opens somebody else's. */
    public function test_favourite_pages_are_shown_to_the_main_user_of_the_member_only(): void
    {
        $member = $this->member();
        $mainUser = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $other = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other]);

        $this->assertTrue($mainUser->can('viewFavouritePages', $member));
        $this->assertFalse($other->can('viewFavouritePages', $member));
        $this->assertFalse($this->userWith('members.view', 'users.view')->can('viewFavouritePages', $member));
        $this->assertFalse($mainUser->can('viewFavouritePages', $this->member()));
    }

    /**
     * The bulk redirection is offered below a thousand addresses. The limit
     * is a constant with no seam, so only the side below it is tried here.
     */
    public function test_redirecting_every_address_is_offered_below_the_limit(): void
    {
        $member = $this->member();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.2']);

        $this->assertSame(1000, MemberPolicy::TOO_MANY_TO_REDIRECT);
        $this->assertTrue($this->userWith('redirect.new')->can('activateRedirection', $member));
        $this->assertFalse($this->userWith('members.view')->can('activateRedirection', $member));
    }

    /** The limit is reached through a Policy with a lower one, so the test needs no thousand addresses. */
    public function test_redirecting_every_address_is_not_offered_from_the_limit_up(): void
    {
        Gate::policy(Member::class, MemberPolicyWithALowLimit::class);
        $reader = $this->userWith('redirect.new');
        $below = $this->member();
        $atTheLimit = $this->member();
        $onDevices = $this->member();

        IpAddress::factory()->createOne(['member_id' => $below->id]);
        IpAddress::factory()->count(2)->create(['member_id' => $atTheLimit->id]);
        IpAddress::factory()->count(3)->create(['member_id' => $onDevices->id]);

        $this->assertTrue($reader->can('activateRedirection', $below));
        $this->assertFalse($reader->can('activateRedirection', $atTheLimit));
        $this->assertFalse($reader->can('activateRedirection', $onDevices));
        $this->assertNull(Gate::forUser($reader)->inspect('activateRedirection', $atTheLimit)->status());
    }

    /**
     * A reader with the right is told the thing does not exist while its
     * module is off; a reader without it is refused and learns nothing
     * about the modules.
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
        $member = $this->memberIn($state);
        $allowed = $this->userWith(...$permissions);
        $refused = $this->userWith('sms.edit');

        $this->assertTrue(Gate::forUser($allowed)->inspect($ability, $member)->allowed());

        app(Settings::class)->set($module->setting(), false);

        $answer = Gate::forUser($allowed)->inspect($ability, $member);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($refused)->inspect($ability, $member);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @return array<string, array{0: string, 1: list<string>, 2: Module, 3?: string}> */
    public static function modules(): array
    {
        return [
            'viewTickets' => ['viewTickets', ['members.view', 'ticket_system.ticket.view'], Module::TicketSystem],
            'viewMembershipInterrupts' => ['viewMembershipInterrupts', ['members.view'], Module::MembershipInterrupt],
            'viewIpAddresses' => ['viewIpAddresses', ['members.view'], Module::Redirection],
            'viewIpAddresses, by what redirection stands on' => ['viewIpAddresses', ['members.view'], Module::Networks],
            'viewAllowedSubnets' => ['viewAllowedSubnets', ['allowed_subnets.allowed_subnet.view'], Module::AllowedSubnets],
            'createNotification' => ['createNotification', ['notifications.member.new'], Module::Notification],
            'viewWhitelists' => ['viewWhitelists', ['members_whitelists.whitelist.view'], Module::Notification],
            'viewDevices' => ['viewDevices', ['devices.view'], Module::Networks],
            'viewConnectionRequests' => ['viewConnectionRequests', ['connection_requests.request.view'], Module::ConnectionRequest],
            'viewWorks, works off' => ['viewWorks', ['works.work.view'], Module::Works],
            'viewWorks, approval off' => ['viewWorks', ['works.work.view'], Module::Approval],
            'editWorks' => ['editWorks', ['works.work.edit'], Module::Works],
            'viewRequests' => ['viewRequests', ['requests.request.view'], Module::Approval],
            'activateRedirection' => ['activateRedirection', ['redirect.new'], Module::Redirection],
        ];
    }

    /** The state of the member is a plain refusal, so it does not tell a reader whether the module is on. */
    public function test_the_state_is_answered_before_the_module(): void
    {
        app(Settings::class)->set(Module::AllowedSubnets->setting(), false);

        $subnets = Gate::forUser($this->userWith('allowed_subnets.allowed_subnet.view'))
            ->inspect('viewAllowedSubnets', $this->memberIn('former'));

        $this->assertFalse($subnets->allowed());
        $this->assertNull($subnets->status());
    }

    /** The parts an applicant and the association do not have are answered as missing, to a reader with the right only. */
    public function test_a_part_the_member_does_not_have_is_answered_404(): void
    {
        $reader = $this->userWith('members.view');
        $stranger = $this->userWith('sms.edit');

        foreach ([$this->memberIn('applicant'), $this->association()] as $member) {
            $this->assertSame(404, Gate::forUser($reader)->inspect('viewMembershipInterrupts', $member)->status());
            $this->assertNull(Gate::forUser($stranger)->inspect('viewMembershipInterrupts', $member)->status());
            $this->assertFalse($stranger->can('viewMembershipInterrupts', $member));
        }
    }

    /** A method added to the Policy without a case here would be a rule nobody proved. */
    #[DataProvider('partsOfTheListing')]
    public function test_a_part_of_the_listing_asks_for_the_members_and_for_what_the_installation_runs(
        string $ability,
        Module|string $switch,
    ): void {
        $settings = app(Settings::class);
        $key = $switch instanceof Module ? $switch->setting() : $switch;
        $settings->set($key, true);

        $this->assertTrue($this->userWith('members.view')->can($ability, Member::class));
        $this->assertFalse($this->userWith('users.view')->can($ability, Member::class));

        $settings->set($key, false);

        $this->assertFalse($this->userWith('members.view')->can($ability, Member::class));
    }

    /** @return array<string, array{string, Module|string}> */
    public static function partsOfTheListing(): array
    {
        return [
            'viewAnyBalance' => ['viewAnyBalance', Module::Finance],
            'viewAnyWhitelistState' => ['viewAnyWhitelistState', Module::Notification],
            'viewAnyRedirection' => ['viewAnyRedirection', 'redirection_enabled'],
            'viewAnySequenceNumber' => ['viewAnySequenceNumber', 'member_sequence_numbers_enabled'],
            'viewAnyMembershipInterrupt' => ['viewAnyMembershipInterrupt', 'membership_interrupt_enabled'],
            'viewAnyCloud' => ['viewAnyCloud', 'networks_enabled'],
        ];
    }

    public function test_an_account_is_opened_with_a_new_member_where_there_are_finances(): void
    {
        $author = $this->userWith('members.new');

        app(Settings::class)->set('finance_enabled', true);
        $this->assertTrue($author->can('createAccount', Member::class));
        $this->assertFalse($this->userWith('members.view')->can('createAccount', Member::class));

        app(Settings::class)->set('finance_enabled', false);
        app()->forgetInstance(Modules::class);
        $this->assertFalse($author->can('createAccount', Member::class));
    }

    public function test_an_archived_member_is_seen_by_who_may_see_the_archive_only(): void
    {
        $member = $this->archivedMember();
        $reader = $this->userWith('members.view', 'members.edit', 'members.name.edit', 'members.notification_settings.edit', 'logs.view');
        $archivist = $this->userWith('members.view', 'members.view_archived', 'members.edit', 'members.name.edit', 'members.notification_settings.edit', 'logs.view');

        $this->assertSame(404, Gate::forUser($reader)->inspect('view', $member)->status());
        $this->assertSame(404, Gate::forUser($reader)->inspect('viewHistory', $member)->status());
        $this->assertFalse($reader->can('viewTrashed', Member::class));
        $this->assertTrue($archivist->can('viewTrashed', Member::class));
        $this->assertTrue($archivist->can('view', $member));
        $this->assertTrue($archivist->can('viewHistory', $member));

        foreach (['update', 'editNotificationSettings', 'viewTickets', 'viewMembershipInterrupts', 'viewIpAddresses', 'createAffiliation'] as $ability) {
            $this->assertFalse($archivist->can($ability, $member), $ability);
        }
    }

    public function test_the_archive_is_restored_and_emptied_by_rights_of_their_own(): void
    {
        $member = $this->archivedMember();
        $sees = ['members.view', 'members.view_archived'];

        foreach (['restore' => 'members.restore', 'forceDelete' => 'members.delete_permanently'] as $ability => $right) {
            $this->assertTrue($this->userWith($right, ...$sees)->can($ability, $member));
            $this->assertFalse($this->userWith($right)->can($ability, $member));
            $this->assertFalse($this->userWith('members.delete', ...$sees)->can($ability, $member));
            $this->assertSame(404, Gate::forUser($this->userWith($right, ...$sees))->inspect($ability, $this->member())->status());
        }
    }

    public function test_the_history_takes_the_right_to_the_audit_log(): void
    {
        $member = $this->member();

        $this->assertTrue($this->userWith('members.view', 'logs.view')->can('viewHistory', $member));
        $this->assertFalse($this->userWith('members.view')->can('viewHistory', $member));
        $this->assertFalse($this->userWith('logs.view')->can('viewHistory', $member));
    }

    public function test_a_member_is_affiliated_where_there_is_another_operator(): void
    {
        $member = $this->member();
        $clerk = $this->userWith('members.new');
        $this->assertFalse($clerk->can('createAffiliation', $member));

        Operator::factory()->createOne();
        $this->assertTrue($clerk->can('createAffiliation', $member->refresh()));
        $this->assertFalse($this->userWith('members.edit')->can('createAffiliation', $member));
        $this->assertFalse($clerk->can('createAffiliation', $this->association()));
    }

    private function archivedMember(): Member
    {
        $member = $this->member(['type' => Affiliation::APPLICANT]);
        $member->delete();

        return $member;
    }

    public function test_every_method_of_the_policy_has_a_case_here(): void
    {
        $covered = array_unique([
            'viewFavouritePages',
            'delete',
            'editFoundedOn',
            'editAddedBy',
            'createAccount',
            'viewHistory',
            'viewTrashed',
            'restore',
            'forceDelete',
            'createAffiliation',
            ...array_column(self::rightsWithoutAMember(), 0),
            ...array_column(self::pairs(), 0),
            ...array_column(self::rightsAskedWithoutTheMember(), 0),
            ...array_column(self::states(), 0),
            ...array_column(self::usersOfAMember(), 0),
            ...array_column(self::modules(), 0),
            ...array_column(self::partsOfTheListing(), 0),
        ]);

        $declared = [];

        foreach (new ReflectionClass(MemberPolicy::class)->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! $method->isConstructor()) {
                $declared[] = $method->name;
            }
        }

        $this->assertSame([], array_values(array_diff($declared, $covered)));
    }

    private function readerOf(Member $member, string ...$permissions): User
    {
        return $this->grant(User::factory()->createOne(['member_id' => $member->id]), ...$permissions);
    }
}

class MemberPolicyWithALowLimit extends MemberPolicy
{
    protected function tooManyToRedirect(): int
    {
        return 2;
    }
}
