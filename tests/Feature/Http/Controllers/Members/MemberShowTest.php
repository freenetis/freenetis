<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembershipTransfer;
use App\Models\Operator;
use App\Models\Street;
use App\Models\Tenant;
use App\Models\Town;
use App\Models\Translation;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}`, the base of a member's page.
 *
 * A field the reader may not see is absent, not present and empty, so the
 * assertions are about the key and not about its value.
 */
class MemberShowTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array EVERY_RIGHT_OF_THE_BASE = [
        'members.view', 'members.entrance_date.view', 'members.leaving_date.view', 'members.comment.view',
        'members.organization_id.view', 'members.vat_organization_identifier.view',
        'membership_transfers.membership_transfer.view', 'users.view', 'users.application_password.view',
        'users.comment.view', 'ticket_system.ticket.view',
    ];

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->getJson('/app/v1/members/'.$this->member()->id)->assertUnauthorized();
    }

    public function test_it_refuses_a_reader_without_the_permission(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/members/'.$this->member()->id.'?lang=cs')
            ->assertForbidden()
            ->assertExactJson(['message' => 'K tomuhle nemáte oprávnění.']);
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/members/9999?lang=cs')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Záznam neexistuje.']);
    }

    public function test_a_reader_with_the_own_right_reads_their_own_member_and_no_other(): void
    {
        $reader = $this->userWith('members.view.own');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$reader->member_id)->assertOk();
        $this->actingAs($reader)->getJson('/app/v1/members/'.$this->member()->id)->assertForbidden();
    }

    public function test_it_names_the_member_and_the_kind_of_membership(): void
    {
        $type = EnumType::factory()->createOne(['value' => 'Regular member']);
        Translation::factory()->createOne([
            'original_term' => 'Regular member',
            'translated_term' => 'Řádný člen',
            'lang' => 'cs',
        ]);
        $member = $this->member(['name' => 'Novákovi', 'type' => $type->id, 'registration' => true, 'locked' => false]);

        $this->detail($member, 'lang=cs')
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.name', 'Novákovi')
            ->assertJsonPath('data.locked', false)
            ->assertJsonPath('data.is_operator', false)
            ->assertJsonCount(1, 'data.affiliations')
            ->assertJsonPath('data.affiliations.0.kind', 'member')
            ->assertJsonPath('data.affiliations.0.type', $type->id)
            ->assertJsonPath('data.affiliations.0.type_name', 'Řádný člen')
            ->assertJsonPath('data.affiliations.0.registration', true);
    }

    public function test_it_says_how_the_member_is_reached_when_it_changed_and_when_the_membership_ends(): void
    {
        $member = $this->member(['leaving_date' => now()->addDays(3)->toDateString()]);
        $main = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $main->contacts()->attach(Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777123456']));
        $main->contacts()->attach(Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777000000']));
        $this->actingAs($main);
        $member->update(['comment' => 'Jiný']);

        $answer = $this->detail($member, reader: $this->userWith('members.view', 'members.leaving_date.view'))->assertOk()
            ->assertJsonPath('data.contacts.phone.value', '777123456')
            ->assertJsonPath('data.contacts.email', null)
            ->assertJsonPath('data.contacts.others', 1)
            ->assertJsonPath('data.affiliations.0.ends_on', now()->addDays(3)->toDateString());
        ContractSchema::assertMatches('app/member', (string) $answer->getContent());
        $this->assertIsString($answer->json('data.last_changed_at'));

        $this->detail($member, reader: $this->userWith('members.view'))->assertJsonMissingPath('data.affiliations.0.ends_on');
        $stays = $this->member(['leaving_date' => null]);
        $this->detail($stays, reader: $this->userWith('members.view', 'members.leaving_date.view'))->assertJsonPath('data.affiliations.0.ends_on', null);
    }

    /** The page branches on the state, so the numbers behind it are not the page's to know. */
    public function test_it_says_what_state_the_membership_is_in(): void
    {
        foreach ([[null, 'active'], [Affiliation::FORMER, 'former'], [Affiliation::APPLICANT, 'applicant']] as [$type, $state]) {
            $this->detail($this->member(['type' => $type]))
                ->assertJsonPath('data.affiliations.0.state', $state)
                ->assertJsonPath('data.is_former', $state === 'former');
        }
    }

    /** The subject that keeps the accounts is no member of itself. */
    public function test_an_operator_says_so_and_has_no_affiliation(): void
    {
        Operator::query()->update(['founded_on' => '2005-03-01']);
        $this->detail($this->association(), reader: $this->userWith('members.view', 'members.entrance_date.view'))
            ->assertJsonPath('data.is_operator', true)
            ->assertJsonPath('data.is_former', false)
            ->assertJsonPath('data.founded_on', '2005-03-01')
            ->assertJsonPath('data.affiliations', []);
        $this->detail($this->association(), reader: $this->userWith('members.view'))->assertJsonMissingPath('data.founded_on');
        $this->detail($this->member(), reader: $this->userWith('members.view', 'members.entrance_date.view'))->assertJsonMissingPath('data.founded_on');
    }

    /** Whose member somebody is needs saying only where there is a choice. */
    public function test_with_several_operators_each_affiliation_names_its_own_and_the_leading_one_is_first(): void
    {
        $member = $this->member(['type' => Affiliation::FORMER, 'leaving_date' => '2024-01-31']);
        $this->detail($member)->assertJsonMissingPath('data.affiliations.0.operator');

        $firm = Operator::factory()->createOne(['member_id' => Member::factory()->createOne(['name' => 'Vlára Net s.r.o.'])->id]);
        $customer = $this->affiliate($member, ['kind' => AffiliationKind::Customer, 'type' => null], $firm);

        $answer = $this->detail($member)
            ->assertJsonPath('data.is_former', false)
            ->assertJsonPath('data.affiliations.0.id', $customer->id)
            ->assertJsonPath('data.affiliations.0.kind', 'customer')
            ->assertJsonPath('data.affiliations.0.operator', ['member_id' => $firm->member_id, 'name' => 'Vlára Net s.r.o.'])
            ->assertJsonPath('data.affiliations.1.state', 'former')
            ->assertJsonPath('data.affiliations.1.operator.member_id', $this->association()->id);
        ContractSchema::assertMatches('app/member', $answer->getContent());
    }

    /** An operator of another tenant is nothing this member could be confused about. */
    public function test_an_operator_of_another_tenant_does_not_count(): void
    {
        $member = $this->member();
        $tenancy = app(Tenancy::class);
        $tenancy->within(Tenant::factory()->createOne(), static fn () => Operator::factory()->createOne());

        $this->detail($member)->assertJsonMissingPath('data.affiliations.0.operator');
    }

    /**
     * What the reader may do travels as actions, and none is declared
     * until the form or operation it leads to exists in this backend.
     */
    public function test_it_carries_actions_and_no_abilities(): void
    {
        $member = $this->member();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $reader = $this->userWith('members.view', 'members.edit', 'members.delete', 'users.edit');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.actions', [])
            ->assertJsonPath('meta.actions', [])
            ->assertJsonMissingPath('data.abilities')
            ->assertJsonMissingPath('data.main_user.abilities');
    }

    /** The finance of a member is a part of the page with an address of its own. */
    public function test_it_carries_no_finance(): void
    {
        $member = $this->member(['entrance_fee' => '500.00', 'debt_payment_rate' => '100.00']);
        $this->creditAccountOf($member);
        app(Settings::class)->set(Module::Finance->setting(), true);

        $this->detail($member)
            ->assertJsonMissingPath('data.credit_account')
            ->assertJsonMissingPath('data.account')
            ->assertJsonMissingPath('data.affiliations.0.account')
            ->assertJsonMissingPath('data.affiliations.0.entrance_fee')
            ->assertJsonMissingPath('data.affiliations.0.debt_payment_rate');
    }

    public function test_it_leaves_out_a_date_the_reader_may_not_see(): void
    {
        $this->detail($this->member(['entrance_date' => '2019-04-01']))->assertJsonMissingPath('data.affiliations.0.entrance_date');
    }

    public function test_it_sends_the_entrance_date_to_a_reader_who_may_see_it(): void
    {
        $member = $this->member(['entrance_date' => '2019-04-01']);

        $this->detail($member, reader: $this->userWith('members.view', 'members.entrance_date.view'))
            ->assertJsonPath('data.affiliations.0.entrance_date', '2019-04-01');
    }

    /** The old version passes the member into almost every check of this page, so an `own` right answers for one's own member. */
    public function test_the_own_right_reaches_the_readers_own_member(): void
    {
        $reader = $this->userWith('members.view', 'members.entrance_date.view.own');
        $own = Member::query()->findOrFail($reader->member_id);
        $this->affiliate($own, ['entrance_date' => '2019-04-01']);
        $other = $this->member(['entrance_date' => '2019-04-01']);

        $this->detail($own, reader: $reader)->assertJsonPath('data.affiliations.0.entrance_date', '2019-04-01');
        $this->detail($other, reader: $reader)->assertJsonMissingPath('data.affiliations.0.entrance_date');
    }

    /**
     * A wrong ability name in the resource would read as "nobody may", so
     * the reader below holds each right and a key that stays missing is a
     * key wired to the wrong ability.
     *
     * @param  list<string>  $permissions
     */
    #[DataProvider('gatedFields')]
    public function test_a_field_with_a_right_of_its_own_waits_for_it(string $path, array $permissions, mixed $value): void
    {
        $member = $this->member([
            'leaving_date' => '2020-06-30',
            'comment' => 'Poznámka k členovi',
            'organization_identifier' => '12345678',
            'vat_organization_identifier' => 'CZ12345678',
        ]);

        $this->detail($member)->assertJsonMissingPath($path);

        $this->detail($member, reader: $this->userWith('members.view', ...$permissions))
            ->assertJsonPath($path, $value);
    }

    /** @return array<string, array{string, list<string>, mixed}> */
    public static function gatedFields(): array
    {
        return [
            'leaving date' => ['data.affiliations.0.leaving_date', ['members.leaving_date.view'], '2020-06-30'],
            'member comment' => ['data.comment', ['members.comment.view'], 'Poznámka k členovi'],
            'organization identifier' => ['data.organization_identifier', ['members.organization_id.view'], '12345678'],
            'vat organization identifier' => [
                'data.vat_organization_identifier',
                ['members.vat_organization_identifier.view'],
                'CZ12345678',
            ],
        ];
    }

    /** The comment on a user is asked with the member whose page it is, not with that user's own member. */
    public function test_the_comment_on_a_user_waits_for_its_own_right(): void
    {
        $member = $this->member();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'comment' => 'Poznámka k uživateli',
        ]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.comment');

        $this->detail($member, reader: $this->userWith('members.view', 'users.comment.view'))
            ->assertJsonPath('data.main_user.comment', 'Poznámka k uživateli');
    }

    public function test_the_application_password_is_only_offered_by_its_own_right(): void
    {
        $member = $this->member();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'application_password' => 'tajne',
        ]);

        $this->detail($member)->assertJsonPath('data.main_user.may_view_application_password', false);

        $answer = $this->detail($member, reader: $this->userWith('members.view', 'users.application_password.view'))
            ->assertJsonPath('data.main_user.may_view_application_password', true);
        $this->assertStringNotContainsString('tajne', (string) $answer->getContent());
    }

    public function test_the_password_of_a_user_never_leaves(): void
    {
        $member = $this->member();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        $this->detail($member)
            ->assertJsonPath('data.main_user.member_id', $member->id)
            ->assertJsonMissingPath('data.main_user.password');
    }

    public function test_a_member_without_a_main_user_says_so(): void
    {
        $this->detail($this->member())->assertJsonPath('data.main_user', null);
    }

    public function test_the_membership_transfers_wait_for_their_own_right(): void
    {
        $member = $this->member();
        $from = $this->member(['name' => 'Dvořákovi']);
        $to = $this->member(['name' => 'Svobodovi']);
        MembershipTransfer::factory()->createOne(['from_affiliation_id' => $this->affiliationOf($from)->id, 'to_affiliation_id' => $this->affiliationOf($member)->id]);
        MembershipTransfer::factory()->createOne(['from_affiliation_id' => $this->affiliationOf($member)->id, 'to_affiliation_id' => $this->affiliationOf($to)->id]);

        $this->detail($member)
            ->assertJsonMissingPath('data.affiliations.0.membership_transfer_in')
            ->assertJsonMissingPath('data.affiliations.0.membership_transfer_out');

        $this->detail($member, reader: $this->userWith('members.view', 'membership_transfers.membership_transfer.view'))
            ->assertJsonPath('data.affiliations.0.membership_transfer_in.0.from_member.name', 'Dvořákovi')
            ->assertJsonPath('data.affiliations.0.membership_transfer_out.0.to_member.name', 'Svobodovi');
    }

    /** The old version marks both states with a star in the title of the page. */
    public function test_it_says_whether_the_membership_is_interrupted_and_ending(): void
    {
        $plain = $this->member();
        $interrupted = $this->member();
        $this->interrupt($interrupted);
        $ending = $this->member();
        $this->interrupt($ending, endsMembership: true);

        $this->detail($plain)
            ->assertJsonPath('data.affiliations.0.interrupted', false)
            ->assertJsonPath('data.affiliations.0.ending_after_interrupt', false);
        $this->detail($interrupted)
            ->assertJsonPath('data.affiliations.0.interrupted', true)
            ->assertJsonPath('data.affiliations.0.ending_after_interrupt', false);
        $this->detail($ending)
            ->assertJsonPath('data.affiliations.0.interrupted', true)
            ->assertJsonPath('data.affiliations.0.ending_after_interrupt', true);
    }

    /** The tab bar is drawn before any part is asked for, so the base says which parts exist for this reader. */
    public function test_it_says_which_parts_the_page_has(): void
    {
        $this->switch(on: [
            Module::TicketSystem, Module::MembershipInterrupt, Module::Networks, Module::Notification,
            Module::Redirection, Module::Finance,
        ]);
        $member = $this->member();

        $this->detail($member)->assertJsonPath('data.sections', [
            'users' => true,
            'contacts' => true,
            // The tickets ask for a right of their own as well.
            'tickets' => false,
            'membership_interrupts' => true,
            'ip_addresses' => true,
            'activities' => false,
        ])->assertJsonPath('data.affiliations.0.sections', ['account' => true]);

        $this->detail($member, reader: $this->userWith('members.view', 'ticket_system.ticket.view'))
            ->assertJsonPath('data.sections.tickets', true);
    }

    public function test_the_finance_that_is_off_takes_the_account_away(): void
    {
        $member = $this->member();
        $this->switch(on: [Module::Finance]);
        $this->detail($member)->assertJsonPath('data.affiliations.0.sections.account', true);

        $this->switch(off: [Module::Finance]);
        $this->detail($member)->assertJsonPath('data.affiliations.0.sections.account', false);
    }

    #[DataProvider('partsBehindModules')]
    public function test_a_module_that_is_off_takes_its_part_away(Module $module, string $section): void
    {
        $this->switch(on: [
            Module::TicketSystem, Module::MembershipInterrupt, Module::Networks, Module::Notification,
            Module::Redirection, Module::Finance,
        ]);
        $member = $this->member();
        $reader = $this->userWith('members.view', 'ticket_system.ticket.view');

        $this->detail($member, reader: $reader)->assertJsonPath('data.sections.'.$section, true);

        $this->switch(off: [$module]);

        $this->detail($member, reader: $reader)
            ->assertJsonPath('data.sections.'.$section, false)
            ->assertJsonPath('data.sections.users', true)
            ->assertJsonPath('data.sections.contacts', true);
    }

    /** @return array<string, array{Module, string}> */
    public static function partsBehindModules(): array
    {
        return [
            'tickets' => [Module::TicketSystem, 'tickets'],
            'interrupts' => [Module::MembershipInterrupt, 'membership_interrupts'],
            'addresses' => [Module::Redirection, 'ip_addresses'],
            'addresses, by what redirection stands on' => [Module::Notification, 'ip_addresses'],
        ];
    }

    /** Neither an applicant nor an operator has a membership to interrupt. */
    public function test_the_state_of_the_member_takes_a_part_away_too(): void
    {
        $this->switch(on: [Module::MembershipInterrupt, Module::Finance]);

        $this->detail($this->member(['type' => Affiliation::APPLICANT]))
            ->assertJsonPath('data.sections.membership_interrupts', false)
            ->assertJsonPath('data.affiliations.0.sections.account', true);

        $this->detail($this->association())->assertJsonPath('data.sections.membership_interrupts', false);
    }

    /** `gps` is a PostGIS point whose X is the longitude, and the page reads a latitude first. */
    public function test_it_reads_the_coordinates_latitude_first(): void
    {
        $point = AddressPoint::factory()->createOne();
        DB::table('address_points')->where('id', $point->id)->update([
            'gps' => DB::raw('ST_SetSRID(ST_MakePoint(17.8733, 49.2619), 4326)'),
        ]);

        $answer = $this->detail($this->member(['address_point_id' => $point->id]));

        $this->assertSame(49.2619, $answer->json('data.address_point.latitude'));
        $this->assertSame(17.8733, $answer->json('data.address_point.longitude'));
    }

    public function test_an_address_without_coordinates_sends_them_as_nothing(): void
    {
        $town = Town::factory()->createOne(['town' => 'Slavičín', 'zip_code' => '763 21']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození'])->id,
            'street_number' => '123',
            'country_id' => Country::factory()->createOne(['country_name' => 'Czech Republic', 'country_iso' => 'CZE'])->id,
        ]);

        $this->detail($this->member(['address_point_id' => $point->id]))
            ->assertJsonPath('data.address_point.street', 'Osvobození')
            ->assertJsonPath('data.address_point.street_number', '123')
            ->assertJsonPath('data.address_point.town', 'Slavičín')
            ->assertJsonPath('data.address_point.country', 'Czechia')
            ->assertJsonPath('data.address_point.latitude', null);
    }

    public function test_a_member_with_no_domicile_says_so(): void
    {
        $this->detail($this->member())->assertJsonPath('data.domicile', null);
    }

    public function test_it_carries_the_domicile_when_the_member_has_one(): void
    {
        $point = AddressPoint::factory()->createOne(['street_number' => '7']);
        $member = $this->member();
        MembersDomicile::factory()->createOne(['member_id' => $member->id, 'address_point_id' => $point->id]);

        $this->detail($member)->assertJsonPath('data.domicile.street_number', '7');
    }

    /** The user who entered the member belongs to a member of their own, and that is the one the right is asked with. */
    public function test_the_own_right_does_not_reach_the_user_who_entered_the_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own', 'users.application_password.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $member->update(['user_id' => User::factory()->createOne(['application_password' => 'tajne'])->id]);

        $this->detail($member, reader: $reader)->assertJsonPath('data.added_by', null);
    }

    public function test_the_own_right_reaches_a_user_of_the_same_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $colleague = User::factory()->createOne(['member_id' => $member->id]);
        $member->update(['user_id' => $colleague->id]);

        $this->detail($member, reader: $reader)->assertJsonPath('data.added_by.id', $colleague->id);
    }

    /** `external_type` is a property in a docblock of the old version and nothing else. */
    public function test_the_detail_sends_no_field_nothing_in_the_old_version_writes(): void
    {
        $this->detail($this->member())->assertJsonMissingPath('data.external_type');
    }

    /** An installation that numbers its members says so; one that does not sends no key. */
    public function test_a_sequence_number_travels_where_the_installation_keeps_one(): void
    {
        $member = $this->member(['sequence_number' => '42']);

        $this->detail($member)->assertJsonMissingPath('data.affiliations.0.sequence_number');

        app(Settings::class)->set('member_sequence_numbers_enabled', true);

        $this->detail($member)->assertJsonPath('data.affiliations.0.sequence_number', '42');
        $this->detail($this->member(['sequence_number' => null]))->assertJsonMissingPath('data.affiliations.0.sequence_number');
    }

    /** The date outlives the self-registration module it used to be shown behind. */
    public function test_the_date_an_applicant_was_connected_travels(): void
    {
        $connected = $this->member(['type' => Affiliation::APPLICANT, 'applicant_connected_from' => '2025-03-01']);

        $this->detail($connected)->assertJsonPath('data.affiliations.0.applicant_connected_from', '2025-03-01');
        $this->detail($this->member())->assertJsonMissingPath('data.affiliations.0.applicant_connected_from');
    }

    /** A number no bigint holds is no record, and neither is a word. */
    public function test_an_id_that_cannot_be_an_id_answers_404_on_every_part_of_the_page(): void
    {
        $reader = $this->userWith('members.view');

        foreach (['', '/users', '/contacts', '/tickets', '/membership-interrupts', '/ip-addresses'] as $part) {
            foreach (['99999999999999999999', '1234567890123456789012345', 'abc', '1e3', '-1'] as $id) {
                $this->actingAs($reader)->getJson('/app/v1/members/'.$id.$part)->assertNotFound();
            }
        }

        $this->actingAs($reader)->getJson('/app/v1/members/999999999999999999')->assertNotFound();
    }

    /** Every key the base can carry is carried here, so a key the schema does not know cannot hide behind a right. */
    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $this->switch(on: [
            Module::TicketSystem, Module::MembershipInterrupt, Module::Networks, Module::Notification,
            Module::Redirection, Module::Finance,
        ]);
        app(Settings::class)->set('member_sequence_numbers_enabled', true);
        $reader = $this->userWith(...self::EVERY_RIGHT_OF_THE_BASE);

        $town = Town::factory()->createOne(['town' => 'Slavičín', 'zip_code' => '763 21']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození'])->id,
            'street_number' => '123',
            'country_id' => Country::factory()->createOne(['country_name' => 'Czech Republic', 'country_iso' => 'CZE'])->id,
        ]);
        DB::table('address_points')->where('id', $point->id)->update([
            'gps' => DB::raw('ST_SetSRID(ST_MakePoint(17.8733, 49.2619), 4326)'),
        ]);

        $member = $this->member([
            'name' => 'Novákovi',
            'type' => EnumType::factory()->createOne(['value' => 'Regular member'])->id,
            'address_point_id' => $point->id,
            'user_id' => $reader->id,
            'sequence_number' => '42',
            'applicant_connected_from' => '2025-03-01',
            'entrance_date' => '2019-04-01',
            'leaving_date' => '2026-12-31',
            'comment' => 'Poznámka',
            'organization_identifier' => '12345678',
            'vat_organization_identifier' => 'CZ12345678',
        ]);
        User::factory()->createOne([
            'member_id' => $member->id, 'type' => UserKind::MainUser, 'name' => 'Jan', 'middle_name' => 'Amos',
            'surname' => 'Novák', 'pre_title' => 'Ing.', 'post_title' => 'Ph.D.', 'birthday' => '1980-05-06',
            'application_password' => 'tajne', 'comment' => 'Poznámka k uživateli',
        ]);
        MembersDomicile::factory()->createOne(['member_id' => $member->id, 'address_point_id' => $point->id]);
        MembershipTransfer::factory()->createOne(['from_affiliation_id' => $this->affiliationOf($this->member())->id, 'to_affiliation_id' => $this->affiliationOf($member)->id]);
        MembershipTransfer::factory()->createOne(['from_affiliation_id' => $this->affiliationOf($member)->id, 'to_affiliation_id' => $this->affiliationOf($this->member())->id]);
        $this->interrupt($member, endsMembership: true);

        $full = $this->detail($member, reader: $reader);

        foreach ([
            'affiliations.0.sequence_number', 'affiliations.0.applicant_connected_from', 'affiliations.0.entrance_date',
            'affiliations.0.leaving_date', 'affiliations.0.type_name', 'affiliations.0.membership_transfer_in.0.from_member.name',
            'affiliations.0.membership_transfer_out.0.to_member.name', 'comment', 'organization_identifier',
            'vat_organization_identifier', 'main_user.actions', 'main_user.comment', 'added_by.id',
            'address_point.latitude', 'domicile.street',
        ] as $key) {
            $this->assertNotNull($full->json('data.'.$key), "The full answer does not carry `{$key}`.");
        }

        ContractSchema::assertMatches('app/member', $full->getContent());

        // The barest answer: no optional key, no main user, nobody who entered the member, no domicile.
        $bare = $this->member(['type' => Affiliation::FORMER]);
        ContractSchema::assertMatches('app/member', $this->detail($bare)->getContent());
    }

    /** A relation added without a `load()` shows here as a failing test instead of a slow page. */
    public function test_the_detail_asks_the_database_a_bounded_number_of_times(): void
    {
        $this->switch(on: [
            Module::TicketSystem, Module::MembershipInterrupt, Module::Networks, Module::Notification,
            Module::Redirection, Module::Finance,
        ]);
        $reader = $this->userWith(
            'members.view',
            'ticket_system.ticket.view',
            'membership_transfers.membership_transfer.view',
            'users.view',
        );
        $plain = $this->member();
        $busy = $this->member(['user_id' => $reader->id]);
        $this->interrupt($busy);
        $this->interrupt($busy, endsMembership: true);

        foreach (range(1, 5) as $index) {
            User::factory()->createOne(['member_id' => $busy->id, 'type' => $index === 1 ? UserKind::MainUser : UserKind::Other]);
            MembershipTransfer::factory()->createOne(['from_affiliation_id' => $this->affiliationOf($this->member())->id, 'to_affiliation_id' => $this->affiliationOf($busy)->id]);
        }

        $this->detail($plain, reader: $reader)->assertOk();

        $few = $this->queriesOf($plain, $reader);
        $many = $this->queriesOf($busy, $reader);

        $this->assertLessThanOrEqual($few + 5, $many, "A plain member cost {$few} queries and a busy one {$many}.");
        $this->assertLessThanOrEqual(22, $many, "The detail asked {$many} queries.");
    }

    private function queriesOf(Member $member, User $reader): int
    {
        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $this->detail($member, reader: $reader)->assertOk();

        return $queries;
    }

    /**
     * @param  list<Module>  $on
     * @param  list<Module>  $off
     */
    private function switch(array $on = [], array $off = []): void
    {
        foreach ($on as $module) {
            app(Settings::class)->set($module->setting(), true);
        }

        foreach ($off as $module) {
            app(Settings::class)->set($module->setting(), false);
        }
    }

    /** @return TestResponse<JsonResponse> */
    private function detail(Member $member, string $query = '', ?User $reader = null): TestResponse
    {
        return $this->actingAs($reader ?? $this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.($query === '' ? '' : '?'.$query));
    }
}
