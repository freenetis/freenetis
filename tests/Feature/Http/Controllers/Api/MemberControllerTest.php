<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Country;
use App\Models\Enums\TransferKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembershipTransfer;
use App\Models\Street;
use App\Models\Town;
use App\Models\Transfer;
use App\Models\Translation;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}` — one member.
 *
 * A field the reader may not see is **absent**, not present and empty, so
 * the assertions are about the key, not about its value.
 */
class MemberControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_refuses_a_reader_without_the_permission(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())->getJson('/app/v1/members/'.$member->id)->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/members/9999')->assertNotFound();
    }

    public function test_it_names_the_member_and_the_kind_of_membership(): void
    {
        $type = EnumType::factory()->createOne(['value' => 'Regular member']);
        Translation::factory()->createOne([
            'original_term' => 'Regular member',
            'translated_term' => 'Řádný člen',
            'lang' => 'cs',
        ]);
        $member = Member::factory()->createOne(['name' => 'Novákovi', 'type' => $type->id]);

        // The language comes from the request, so the test asks in it.
        $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'?lang=cs')
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.name', 'Novákovi')
            ->assertJsonPath('data.type_name', 'Řádný člen');
    }

    public function test_it_leaves_out_a_date_the_reader_may_not_see(): void
    {
        $member = Member::factory()->createOne(['entrance_date' => '2019-04-01']);

        $this->detail($member)->assertJsonMissingPath('data.entrance_date');
    }

    public function test_it_sends_the_entrance_date_to_a_reader_who_may_see_it(): void
    {
        $member = Member::factory()->createOne(['entrance_date' => '2019-04-01']);
        $reader = $this->userWith('members.view', 'members.entrance_date.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.entrance_date', '2019-04-01');
    }

    /**
     * The old version passes the member's id into almost every check on this
     * page, which lets an `own` right answer for the reader's own member.
     * In production those rights are granted to live groups.
     */
    public function test_the_own_right_reaches_the_readers_own_member(): void
    {
        $reader = $this->userWith('members.view', 'members.entrance_date.view.own');
        $own = Member::query()->findOrFail($reader->member_id);
        $own->update(['entrance_date' => '2019-04-01']);
        $other = Member::factory()->createOne(['entrance_date' => '2019-04-01']);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$own->id)
            ->assertJsonPath('data.entrance_date', '2019-04-01');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$other->id)
            ->assertJsonMissingPath('data.entrance_date');
    }

    /**
     * Every field with a right of its own, in both directions at once.
     *
     * The resource wires each key to a policy ability by name, and a wrong
     * name there would read as "nobody may" — which looks like working
     * authorization. The reader below holds each right, so a key that stays
     * missing is a key wired to the wrong ability.
     *
     * @param  list<string>  $permissions
     */
    #[DataProvider('gatedFields')]
    public function test_a_field_with_a_right_of_its_own_waits_for_it(
        string $path,
        array $permissions,
        mixed $value,
    ): void {
        $member = Member::factory()->createOne([
            'leaving_date' => '2020-06-30',
            'comment' => 'Poznámka k členovi',
            'organization_identifier' => '12345678',
            'vat_organization_identifier' => 'CZ12345678',
        ]);

        $this->detail($member)->assertJsonMissingPath($path);

        $reader = $this->userWith('members.view', ...$permissions);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath($path, $value);
    }

    /** @return array<string, array{string, list<string>, mixed}> */
    public static function gatedFields(): array
    {
        return [
            'leaving date' => ['data.leaving_date', ['members.leaving_date.view'], '2020-06-30'],
            'member comment' => ['data.comment', ['members.comment.view'], 'Poznámka k členovi'],
            'organization identifier' => [
                'data.organization_identifier',
                ['members.organization_id.view'],
                '12345678',
            ],
            'vat organization identifier' => [
                'data.vat_organization_identifier',
                ['members.vat_organization_identifier.view'],
                'CZ12345678',
            ],
        ];
    }

    /**
     * The comment on a user is asked with the **member** whose page it is,
     * the way the old version asks it — not with that user's own member.
     */
    public function test_the_comment_on_a_user_waits_for_its_own_right(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'comment' => 'Poznámka k uživateli',
        ]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.comment');

        $reader = $this->userWith('members.view', 'users.comment.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.main_user.comment', 'Poznámka k uživateli');
    }

    public function test_the_membership_transfers_wait_for_their_own_right(): void
    {
        $member = Member::factory()->createOne();
        $other = Member::factory()->createOne(['name' => 'Dvořákovi']);
        MembershipTransfer::factory()->createOne([
            'from_member_id' => $other->id,
            'to_member_id' => $member->id,
        ]);

        $this->detail($member)->assertJsonMissingPath('data.membership_transfer_in');

        $reader = $this->userWith('members.view', 'membership_transfers.membership_transfer.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.membership_transfer_in.0.from_member.name', 'Dvořákovi');
    }

    /**
     * The tab bar is drawn before any listing is asked for, so the detail
     * says which of them are there.
     */
    public function test_it_says_which_listings_the_page_has(): void
    {
        app(Settings::class)->set('membership_interrupt_enabled', true);
        app(Settings::class)->set('redirection_enabled', false);
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.sections.users', true)
            ->assertJsonPath('data.sections.contacts', true)
            ->assertJsonPath('data.sections.membership_interrupts', true)
            ->assertJsonPath('data.sections.ip_addresses', false)
            // The tickets listing asks for a right of its own as well.
            ->assertJsonPath('data.sections.tickets', false);
    }

    public function test_a_module_that_is_off_closes_the_links_that_need_it(): void
    {
        app(Settings::class)->set('notification_enabled', false);
        app(Settings::class)->set('finance_enabled', false);
        $member = Member::factory()->createOne();
        $admin = $this->userWith(
            'members.view',
            'notifications.member.new',
            'members_whitelists.whitelist.view',
            'members.fees.view',
        );

        $this->actingAs($admin)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.abilities.new_notification', false)
            ->assertJsonPath('data.abilities.view_whitelists', false)
            ->assertJsonPath('data.abilities.view_fees', false);
    }

    /** A membership that has an end can be restored; one that has none cannot. */
    public function test_ending_and_restoring_a_membership_swap_with_the_state(): void
    {
        $editor = $this->userWith('members.view', 'members.edit');
        $current = Member::factory()->createOne();
        $former = Member::factory()->createOne([
            'type' => Member::FORMER,
            'leaving_date' => '2025-06-30',
        ]);

        $this->actingAs($editor)->getJson('/app/v1/members/'.$current->id)
            ->assertJsonPath('data.abilities.end_membership', true)
            ->assertJsonPath('data.abilities.restore_membership', false);

        $this->actingAs($editor)->getJson('/app/v1/members/'.$former->id)
            ->assertJsonPath('data.abilities.end_membership', false)
            ->assertJsonPath('data.abilities.restore_membership', true);
    }

    /**
     * Restoring is one action with one right, wherever the page puts it.
     *
     * The old version offers it twice: as a link for a former member and
     * as an icon beside the leaving date of one who is not, where it asks
     * for no right at all and the action behind it then refuses
     * (`members/show.php:63`). A member with a leaving date and the right
     * to be edited can be restored, former or not.
     */
    public function test_a_member_with_an_end_but_still_a_member_can_be_restored(): void
    {
        $leaving = Member::factory()->createOne(['leaving_date' => '2025-06-30']);

        $this->actingAs($this->userWith('members.view', 'members.edit'))
            ->getJson('/app/v1/members/'.$leaving->id)
            ->assertJsonPath('data.is_former', false)
            ->assertJsonPath('data.abilities.restore_membership', true);
    }

    /**
     * The right is the one the action asks, which accepts `own`: a member
     * who may edit their own record may restore their own membership.
     *
     * This pins a deliberate widening rather than a fix — the old page
     * makes such a reader find the address themselves — so it holds for
     * the commit before this one too.
     */
    public function test_a_member_may_be_offered_the_restore_of_their_own_membership(): void
    {
        $member = Member::factory()->createOne([
            'type' => Member::FORMER,
            'leaving_date' => '2025-06-30',
        ]);
        $owner = User::factory()->createOne(['member_id' => $member->id]);
        $this->grant($owner, 'members.view.own', 'members.edit.own');

        $this->actingAs($owner)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.abilities.restore_membership', true);
    }

    public function test_the_same_reader_is_offered_nothing_on_somebody_elses_page(): void
    {
        $other = Member::factory()->createOne([
            'type' => Member::FORMER,
            'leaving_date' => '2025-06-30',
        ]);
        $reader = $this->userWith('members.view', 'members.edit.own');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$other->id)
            ->assertJsonPath('data.abilities.restore_membership', false);
    }

    public function test_a_reader_who_may_not_edit_is_not_offered_the_restore(): void
    {
        $leaving = Member::factory()->createOne(['leaving_date' => '2025-06-30']);

        $this->actingAs($this->userWith('members.view', 'members.leaving_date.view'))
            ->getJson('/app/v1/members/'.$leaving->id)
            ->assertJsonPath('data.leaving_date', '2025-06-30')
            ->assertJsonPath('data.abilities.restore_membership', false);
    }

    /**
     * A membership transfer is offered to a former member without debt —
     * and a member with no account has no debt either.
     */
    public function test_a_former_member_in_debt_is_offered_no_membership_transfer(): void
    {
        $admin = $this->userWith('members.view', 'membership_transfers.membership_transfer.new');
        $credit = AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        $indebted = Member::factory()->createOne(['type' => Member::FORMER]);
        Account::factory()->createOne([
            'member_id' => $indebted->id,
            'account_attribute_id' => $credit->id,
            'balance' => '-250.00',
        ]);
        $withoutAccount = Member::factory()->createOne(['type' => Member::FORMER]);

        $this->actingAs($admin)->getJson('/app/v1/members/'.$indebted->id)
            ->assertJsonPath('data.abilities.new_membership_transfer', false);

        $this->actingAs($admin)->getJson('/app/v1/members/'.$withoutAccount->id)
            ->assertJsonPath('data.abilities.new_membership_transfer', true);
    }

    /** The abilities about the member's own user travel with that user. */
    public function test_the_user_carries_what_may_be_done_with_them(): void
    {
        app(Settings::class)->set('networks_enabled', true);
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $reader = $this->userWith('members.view', 'devices.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.main_user.abilities.view_devices', true)
            ->assertJsonPath('data.main_user.abilities.change_password', false)
            ->assertJsonPath('data.main_user.abilities.view_favourite_pages', false);
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('gatedAbilities')]
    public function test_an_ability_follows_its_own_right(string $ability, array $permissions): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)->assertJsonPath('data.abilities.'.$ability, false);

        $reader = $this->userWith('members.view', ...$permissions);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.abilities.'.$ability, true);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function gatedAbilities(): array
    {
        return [
            'edit the member' => ['update', ['members.edit']],
            'administrate the variable symbols' => ['manage_variable_symbols', ['variable_symbols.view']],
            'see the application password' => ['view_application_password', ['users.application_password.view']],
        ];
    }

    public function test_what_was_paid_towards_the_entrance_fee_is_a_sum(): void
    {
        $member = Member::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
        ]);
        foreach (['100.00', '250.50'] as $amount) {
            Transfer::factory()->createOne([
                'origin_id' => $account->id,
                'type' => TransferKind::EntranceFee,
                'amount' => $amount,
            ]);
        }

        $this->detail($member)->assertJsonPath('data.credit_account.entrance_fee_paid', '350.50');
    }

    /** Nothing paid is zero, not a key that quietly disappears. */
    public function test_nothing_paid_towards_the_entrance_fee_is_zero(): void
    {
        $member = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
        ]);

        $this->detail($member)->assertJsonPath('data.credit_account.entrance_fee_paid', '0.00');
    }

    /**
     * One member in the production copy has two credit accounts, and the
     * old version takes the first by id. An eager-loaded `hasOne` keeps the
     * **last** row of the set, which is the other one.
     */
    public function test_a_member_with_two_credit_accounts_gets_the_first(): void
    {
        $member = Member::factory()->createOne();
        $credit = AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        $first = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => $credit->id,
            'balance' => '100.00',
        ]);
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => $credit->id,
            'balance' => '900.00',
        ]);

        $this->detail($member)
            ->assertJsonPath('data.credit_account.id', $first->id)
            ->assertJsonPath('data.credit_account.balance', '100.00');
    }

    /**
     * `gps` is a PostGIS point whose X is the longitude; the page reads a
     * latitude first. Swapped, every Czech address lands in the Arabian Sea.
     */
    public function test_it_reads_the_coordinates_latitude_first(): void
    {
        $point = AddressPoint::factory()->createOne();
        DB::table('address_points')->where('id', $point->id)->update([
            'gps' => DB::raw('ST_SetSRID(ST_MakePoint(17.8733, 49.2619), 4326)'),
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $answer = $this->detail($member);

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
            'country_id' => Country::factory()->createOne(['country_name' => 'Česko'])->id,
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $this->detail($member)
            ->assertJsonPath('data.address_point.street', 'Osvobození')
            ->assertJsonPath('data.address_point.street_number', '123')
            ->assertJsonPath('data.address_point.town', 'Slavičín')
            ->assertJsonPath('data.address_point.country', 'Česko')
            ->assertJsonPath('data.address_point.latitude', null);
    }

    public function test_a_member_with_no_domicile_says_so(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)->assertJsonPath('data.domicile', null);
    }

    public function test_it_carries_the_domicile_when_the_member_has_one(): void
    {
        $point = AddressPoint::factory()->createOne(['street_number' => '7']);
        $member = Member::factory()->createOne();
        MembersDomicile::factory()->createOne(['member_id' => $member->id, 'address_point_id' => $point->id]);

        $this->detail($member)->assertJsonPath('data.domicile.street_number', '7');
    }

    /**
     * The user who entered the member belongs to a member of their own, and
     * that is the member the right is asked with. Of the members in the
     * production copy, 4544 of 4588 were entered by somebody else's user.
     */
    public function test_the_own_right_does_not_reach_the_user_who_entered_the_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own', 'users.application_password.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $member->update(['user_id' => User::factory()->createOne(['application_password' => 'tajne'])->id]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.added_by', null);
    }

    public function test_the_own_right_reaches_a_user_of_the_same_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $colleague = User::factory()->createOne(['member_id' => $member->id]);
        $member->update(['user_id' => $colleague->id]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.added_by.id', $colleague->id);
    }

    public function test_the_application_password_waits_for_its_own_right(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'application_password' => 'tajne',
        ]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.application_password');

        $reader = $this->userWith('members.view', 'users.application_password.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.main_user.application_password', 'tajne');
    }

    public function test_the_password_of_a_user_never_leaves(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.password');
    }

    public function test_the_credit_account_brings_its_symbols_and_what_was_paid(): void
    {
        $member = Member::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
            'balance' => '1500.00',
        ]);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);

        $this->detail($member)
            ->assertJsonPath('data.credit_account.balance', '1500.00')
            ->assertJsonPath('data.credit_account.variable_symbols.0.variable_symbol', '9001');
    }

    /** The old version looks up no account with the finance module off. */
    public function test_the_credit_account_waits_for_the_finance_module(): void
    {
        app(Settings::class)->set('finance_enabled', false);
        $member = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
        ]);

        $this->detail($member)->assertJsonMissingPath('data.credit_account');
    }

    /** Nor for the association, which is not a member who pays. */
    public function test_the_association_has_no_finance_block(): void
    {
        $reader = $this->userWith('members.view');
        $association = Member::query()->find(Member::ASSOCIATION)
            ?? Member::factory()->createOne(['id' => Member::ASSOCIATION]);
        Account::factory()->createOne([
            'member_id' => $association->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
        ]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$association->id)
            ->assertJsonMissingPath('data.credit_account');
    }

    /**
     * Deleting a member is not offered at all: the old version asks a
     * condition that can never be true, so the link it guards is one the
     * old page never draws.
     */
    public function test_it_offers_no_way_to_delete_a_member(): void
    {
        $member = Member::factory()->createOne();
        $admin = $this->userWith('members.view', 'members.delete');

        $abilities = (array) $this->actingAs($admin)
            ->getJson('/app/v1/members/'.$member->id)->json('data.abilities');

        $this->assertArrayNotHasKey('delete', $abilities);
    }

    public function test_a_former_member_is_not_offered_the_form(): void
    {
        $former = Member::factory()->createOne(['type' => Member::FORMER]);
        $editor = $this->userWith('members.view', 'members.edit');

        $this->actingAs($editor)->getJson('/app/v1/members/'.$former->id)
            ->assertJsonPath('data.is_former', true)
            ->assertJsonPath('data.abilities.update', false);
    }

    /**
     * The notes left on the account travel with it.
     *
     * The old version sent the thread twice — glued into one string for a
     * tooltip and again as rows — and the page only ever drew the rows.
     */
    public function test_the_account_carries_the_notes_left_on_it(): void
    {
        // The reader is made first on purpose: the member made first in a
        // test gets id 1, which is the association, and the association has
        // no finance block to carry anything.
        $reader = $this->userWith('members.view');
        $member = Member::factory()->createOne();
        $thread = CommentsThread::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
            'comments_thread_id' => $thread->id,
        ]);
        $author = User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák']);

        foreach (['2025-01-01 10:00:00' => 'Starší', '2026-01-01 10:00:00' => 'Novější'] as $when => $text) {
            Comment::factory()->createOne([
                'comments_thread_id' => $thread->id,
                'user_id' => $author->id,
                'text' => $text,
                'datetime' => $when,
            ]);
        }

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.credit_account.id', $account->id)
            ->assertJsonPath('data.credit_account.comments.0.text', 'Novější')
            ->assertJsonPath('data.credit_account.comments.1.text', 'Starší')
            ->assertJsonPath('data.credit_account.comments.0.user.name', 'Jan Novák');
    }

    public function test_an_account_with_no_thread_has_no_notes(): void
    {
        $reader = $this->userWith('members.view');
        $member = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
            'comments_thread_id' => null,
        ]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.credit_account.comments', []);
    }

    public function test_the_abilities_say_what_the_reader_may_do(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)->assertJsonPath('data.abilities.update', false);

        $editor = $this->userWith('members.view', 'members.edit');

        $this->actingAs($editor)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.abilities.update', true);
    }

    public function test_the_association_is_marked_as_itself(): void
    {
        $reader = $this->userWith('members.view');
        $association = Member::query()->find(Member::ASSOCIATION)
            ?? Member::factory()->createOne(['id' => Member::ASSOCIATION]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$association->id)
            ->assertJsonPath('data.is_association', true);
    }

    /**
     * The detail is one request, and it stays one request.
     *
     * Everything it needs is eager-loaded in the controller, so the number
     * of queries does not grow with the member: no relation is reached for
     * while the resource is building the answer. It stands at twelve, of
     * which the thirty-five `abilities` cost exactly one — the reader's
     * permissions are loaded once per request and every decision after
     * that is a lookup in that set.
     *
     * The number below is a ceiling, not a target: it is here so that a
     * relation added without a `load()` shows up as a failing test rather
     * than as a slow page.
     */
    public function test_the_detail_asks_the_database_a_bounded_number_of_times(): void
    {
        $member = Member::factory()->createOne();
        $reader = $this->userWith('members.view');

        foreach (range(1, 5) as $index) {
            User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Uživatel'.$index]);
        }

        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)->assertOk();

        $this->assertLessThanOrEqual(15, $queries, "Detail položil {$queries} dotazů.");
    }

    /**
     * Transfers belong to an account, so a member without one is offered
     * nothing to look at — the old version builds that link out of the
     * account's id and gets an address with nothing on the end of it
     * (`members.php:2253`).
     */
    public function test_a_member_with_no_account_is_not_offered_its_transfers(): void
    {
        $reader = $this->userWith('members.view', 'accounts.transfers.view');
        $credit = AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);

        $withAccount = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $withAccount->id,
            'account_attribute_id' => $credit->id,
        ]);
        $withoutAccount = Member::factory()->createOne();

        $this->actingAs($reader)->getJson('/app/v1/members/'.$withAccount->id)
            ->assertJsonPath('data.abilities.view_transfers', true);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$withoutAccount->id)
            ->assertJsonPath('data.abilities.view_transfers', false);
    }

    /** An applicant who filed the application can be approved. */
    public function test_an_applicant_with_an_application_may_be_approved(): void
    {
        $editor = $this->userWith('members.view', 'members.edit');

        $filed = Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);
        $unfiled = Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => false]);
        $regular = Member::factory()->createOne(['registration' => true]);

        $this->actingAs($editor)->getJson('/app/v1/members/'.$filed->id)
            ->assertJsonPath('data.abilities.approve_applicant', true);

        $this->actingAs($editor)->getJson('/app/v1/members/'.$unfiled->id)
            ->assertJsonPath('data.abilities.approve_applicant', false);

        $this->actingAs($editor)->getJson('/app/v1/members/'.$regular->id)
            ->assertJsonPath('data.abilities.approve_applicant', false);
    }

    public function test_a_reader_who_may_not_edit_is_not_offered_the_approval(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);

        $this->detail($applicant)->assertJsonPath('data.abilities.approve_applicant', false);
    }

    /**
     * `external_type` is a property in a docblock and nothing else — not
     * in this branch, not in `develop`, not in `enterprise` — so nobody
     * maintains a key nobody reads.
     */
    public function test_the_detail_sends_no_field_nothing_in_the_old_version_writes(): void
    {
        $this->detail(Member::factory()->createOne())
            ->assertJsonMissingPath('data.external_type');
    }

    /**
     * An installation that numbers its members says so; one that does not
     * sends no key, and the page has no row to draw.
     */
    public function test_a_sequence_number_travels_where_the_installation_keeps_one(): void
    {
        $member = Member::factory()->createOne(['sequence_number' => '42']);

        $this->detail($member)->assertJsonMissingPath('data.sequence_number');

        app(Settings::class)->set('member_sequence_numbers_enabled', true);

        $this->detail($member)->assertJsonPath('data.sequence_number', '42');
    }

    public function test_a_member_with_no_number_sends_none_either(): void
    {
        app(Settings::class)->set('member_sequence_numbers_enabled', true);

        $this->detail(Member::factory()->createOne(['sequence_number' => null]))
            ->assertJsonMissingPath('data.sequence_number');
    }

    /**
     * The date an applicant was connected outlives the self-registration
     * module it used to be shown behind: the enterprise branch writes it
     * when a device of theirs is set up (`controllers/devices.php:1610`).
     */
    public function test_the_date_an_applicant_was_connected_travels(): void
    {
        $connected = Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'applicant_connected_from' => '2025-03-01',
        ]);

        $this->detail($connected)
            ->assertJsonPath('data.applicant_connected_from', '2025-03-01');

        $this->detail(Member::factory()->createOne())
            ->assertJsonMissingPath('data.applicant_connected_from');
    }

    /** @return TestResponse<JsonResponse> */
    private function detail(Member $member): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id);
    }
}
