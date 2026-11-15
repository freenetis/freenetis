<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Fee;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembershipTransfer;
use App\Models\Street;
use App\Models\Town;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `members/show` — detail člena bez vnořených výpisů.
 */
class MemberDetailTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_without_the_permission_the_detail_is_refused(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())->getJson('/app/v1/members/show/'.$member->id)->assertForbidden();
    }

    public function test_a_member_that_is_not_there_is_not_found(): void
    {
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/members/show/9999')->assertNotFound();
    }

    /**
     * Stránka `members/show/[id]` frontendu čte celý payload najednou
     * a každý klíč si pojmenovává sama (`interface.ts`). Co se přejmenuje
     * nebo vypadne, se na ní projeví prázdnou záložkou, ne chybou — proto
     * je ten výčet tady.
     */
    public function test_the_detail_carries_every_key_the_page_reads(): void
    {
        $member = Member::factory()->createOne();

        $data = $this->detail($member)->json('data');

        $this->assertIsArray($data);
        $this->assertSame([
            'title', 'type', 'member_state_flags', 'can_approve_applicant',
            'member', 'user', 'member_user', 'contacts',
            'account', 'variable_symbols', 'comments', 'account_comments',
            'entrance_fee_paid', 'entrance_fee_left', 'fee', 'expiration_info',
            'address_point_data', 'domicile_address_point_data',
            'membership_transfer_from_member', 'membership_transfer_to_member',
            'member_links', 'user_links', 'acl', 'settings',
            'traffic_enabled', 'total_traffic', 'today_traffic', 'month_traffic',
            'action_logs', 'is_association',
            'ticket_grid', 'users_grid', 'contacts_grid',
            'membership_interrupts_grid', 'redir_grid', 'breadcrumbs',
        ], array_keys($data));
    }

    public function test_the_title_is_the_type_and_the_name(): void
    {
        $member = $this->memberOfType('Řádný člen', name: 'Novákovi');

        $this->detail($member)
            ->assertJsonPath('data.title', 'Řádný člen Novákovi')
            ->assertJsonPath('data.type', 'Řádný člen')
            ->assertJsonPath('data.member_state_flags', []);
    }

    /** Přerušené členství a jeho konec jsou v nadpisu dvě písmena. */
    public function test_an_interrupted_membership_is_marked_in_the_title(): void
    {
        $member = $this->memberOfType('Řádný člen', name: 'Novákovi');
        $fee = MembersFee::factory()->createOne([
            'member_id' => $member->id,
            'fee_id' => Fee::factory(),
            'activation_date' => now()->subMonth(),
            'deactivation_date' => now()->addMonth(),
        ]);
        MembershipInterrupt::factory()->createOne([
            'member_id' => $member->id,
            'members_fee_id' => $fee->id,
            'end_after_interrupt_end' => 1,
        ]);

        $this->detail($member)
            ->assertJsonPath('data.member_state_flags', ['I', 'E'])
            ->assertJsonPath('data.title', 'Řádný člen Novákovi (I + E)');
    }

    /** Žadatel, který podal přihlášku, jde přijmout — a nadpis to řekne. */
    public function test_an_applicant_with_an_application_can_be_approved(): void
    {
        $member = Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);
        $admin = $this->userWith('members.view', 'members.edit');

        $answer = $this->actingAs($admin)->getJson('/app/v1/members/show/'.$member->id);

        $answer->assertJsonPath('data.can_approve_applicant', true);
        $title = $answer->json('data.title');

        $this->assertIsString($title);
        $this->assertStringContainsString('Approve application for membership', $title);
    }

    public function test_an_applicant_without_an_application_cannot(): void
    {
        $member = Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => false]);
        $admin = $this->userWith('members.view', 'members.edit');

        $this->actingAs($admin)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.can_approve_applicant', false);
    }

    /**
     * Datum vstupu a odchodu se posílá jen tomu, kdo na ně má právo;
     * stará verze je jinak přepíše na `false` (`members.php:2405`).
     */
    public function test_the_dates_of_membership_wait_for_the_permission(): void
    {
        $member = Member::factory()->createOne(['entrance_date' => '2019-04-01', 'leaving_date' => '2024-09-01']);

        $this->detail($member)
            ->assertJsonPath('data.member.data.entrance_date', false)
            ->assertJsonPath('data.member.data.leaving_date', false);

        $reader = $this->userWith('members.view', 'members.entrance_date.view', 'members.leaving_date.view');

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.member.data.entrance_date', '2019-04-01')
            ->assertJsonPath('data.member.data.leaving_date', '2024-09-01');
    }

    /**
     * Heslo v odpovědi není nikdy, aplikační heslo jen s právem.
     *
     * `application_password` leží v databázi v otevřené podobě (nález
     * F1.2), takže ho detail posílá, jen když se na něj někdo smí dívat.
     */
    public function test_the_user_arrives_without_passwords_nobody_may_see(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'password' => 'tajne-heslo-v-hashi',
            'application_password' => 'otevrene-aplikacni-heslo',
        ]);

        $answer = (string) $this->detail($member)->getContent();

        $this->assertStringNotContainsString('tajne-heslo-v-hashi', $answer);
        $this->assertStringNotContainsString('otevrene-aplikacni-heslo', $answer);

        $reader = $this->userWith('members.view', 'users.application_password.view');

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.user.data.application_password', 'otevrene-aplikacni-heslo');
    }

    public function test_the_addresses_arrive_as_the_page_reads_them(): void
    {
        $town = Town::factory()->createOne(['town' => 'Slavičín', 'quarter' => 'Hrádek', 'zip_code' => '763 21']);
        $street = Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => $street->id,
            'street_number' => '123',
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);
        MembersDomicile::factory()->createOne(['member_id' => $member->id, 'address_point_id' => $point->id]);

        $this->detail($member)
            ->assertJsonPath('data.address_point_data.address', 'Osvobození 123')
            ->assertJsonPath('data.address_point_data.town', 'Slavičín-Hrádek, 763 21')
            ->assertJsonPath('data.address_point_data.map_query', 'Osvobození 123, Slavičín-Hrádek, 763 21')
            ->assertJsonPath('data.domicile_address_point_data.address', 'Osvobození 123');
    }

    public function test_a_member_with_no_domicile_says_so(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)->assertJsonPath('data.domicile_address_point_data', null);
    }

    /** Bod bez souřadnic pošle obě prázdné, aby mapa věděla, že nemá kam. */
    public function test_an_address_without_coordinates_sends_no_place_for_the_map(): void
    {
        $point = AddressPoint::factory()->createOne();
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $this->detail($member)
            ->assertJsonPath('data.address_point_data.gpsx', null)
            ->assertJsonPath('data.address_point_data.gpsy', null);
    }

    /**
     * Co si stránka vyzvedává pod `data`, musí přijít zabalené.
     *
     * `interface.ts` čte `variable_symbols?.data`, `acl?.data`
     * i `membership_transfer_*?.data` — holé pole se na stránce ztratí
     * beze slova, jen se nevykreslí.
     */
    public function test_the_values_the_page_unwraps_arrive_wrapped(): void
    {
        $member = Member::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
        ]);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);

        $this->detail($member)
            ->assertJsonPath('data.variable_symbols._instance', 'Variable_Symbol_Model_Iterator')
            ->assertJsonPath('data.acl._instance', 'stdClass')
            ->assertJsonPath('data.contacts._instance', 'Contact_Model_Iterator')
            ->assertJsonPath('data.settings._instance', 'stdClass');
    }

    public function test_the_credit_account_brings_its_symbols_and_comments(): void
    {
        $member = Member::factory()->createOne(['entrance_fee' => '500.00']);
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'balance' => '125.50',
        ]);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);

        $this->detail($member)
            ->assertJsonPath('data.account._instance', 'Account_Model')
            ->assertJsonPath('data.account.data.balance', '125.50')
            ->assertJsonPath('data.variable_symbols.data.0.variable_symbol', '9001')
            ->assertJsonPath('data.entrance_fee_paid', '0.00')
            ->assertJsonPath('data.entrance_fee_left', '500.00');
    }

    /**
     * Pravidelný příspěvek a datum vypršení jsou výpočet nad poplatky
     * a odečty, ne čtení — port financí je fáze 5, takže je detail zatím
     * posílá prázdné.
     */
    public function test_the_fee_and_the_expiry_wait_for_the_finance_port(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.fee', null)
            ->assertJsonPath('data.expiration_info', null);
    }

    public function test_a_membership_transfer_names_the_member_on_the_other_side(): void
    {
        $member = Member::factory()->createOne();
        $other = Member::factory()->createOne(['name' => 'Svobodovi']);
        MembershipTransfer::factory()->createOne(['from_member_id' => $member->id, 'to_member_id' => $other->id]);

        $this->detail($member)
            ->assertJsonPath('data.membership_transfer_from_member.data.member_id', $other->id)
            ->assertJsonPath('data.membership_transfer_from_member.data.member_name', 'Svobodovi')
            ->assertJsonPath('data.membership_transfer_to_member', null);
    }

    public function test_the_access_flags_follow_what_the_reader_may_do(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.acl.data.can_view_entrance_date', false)
            ->assertJsonPath('data.acl.data.can_view_users', false);

        $reader = $this->userWith('members.view', 'members.entrance_date.view', 'users.view');

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.acl.data.can_view_entrance_date', true)
            ->assertJsonPath('data.acl.data.can_view_users', true);
    }

    /**
     * Kdo má právo jen „na vlastní", vidí na své stránce totéž.
     *
     * Stará verze předává do skoro každé kontroly na detailu id člena,
     * takže přijme i `*_own`, když se čtenář dívá na svého vlastního
     * člena (`AclService::can()`). V produkci jsou tak udělená práva na
     * práce dvanácti skupinám, na zařízení čtyřem, na datum vstupu dvěma
     * — bez téhle větve by o půlku stránky přišli.
     */
    public function test_someone_with_only_the_own_right_sees_their_own_member(): void
    {
        $viewer = $this->userWith(
            'members.view',
            'members.entrance_date.view.own',
            'users.application_password.view.own',
            'devices.view.own',
        );
        $member = Member::query()->findOrFail($viewer->member_id);
        $member->update(['entrance_date' => '2019-04-01']);
        $viewer->update(['type' => UserKind::MainUser, 'application_password' => 'otevrene-aplikacni-heslo']);

        $answer = $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id);

        $answer->assertJsonPath('data.acl.data.can_view_entrance_date', true)
            ->assertJsonPath('data.member.data.entrance_date', '2019-04-01')
            ->assertJsonPath('data.user.data.application_password', 'otevrene-aplikacni-heslo');

        $this->assertContains(
            'devices/show_by_user/'.$viewer->id,
            array_map(
                static fn (mixed $link): mixed => is_array($link) ? $link['url'] : null,
                (array) $answer->json('data.user_links'),
            ),
        );
    }

    /** A u cizího člena mu totéž právo nestačí. */
    public function test_the_own_right_does_not_reach_somebody_elses_member(): void
    {
        $viewer = $this->userWith('members.view', 'members.entrance_date.view.own');
        $other = Member::factory()->createOne(['entrance_date' => '2019-04-01']);

        $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$other->id)
            ->assertJsonPath('data.acl.data.can_view_entrance_date', false)
            ->assertJsonPath('data.member.data.entrance_date', false);
    }

    /**
     * Převod členství nabídne bývalý člen bez dluhu — a bez účtu taky.
     *
     * `Member_Model::get_balance()` vrací u člena bez kreditního účtu
     * nulu a `0 >= 0` projde (`models/member.php:1546`), takže podmínka
     * „má účet" by ho vyřadila proti staré verzi.
     */
    public function test_a_former_member_in_debt_is_offered_no_membership_transfer(): void
    {
        $credit = AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]);
        $admin = $this->userWith('members.view', 'members.edit', 'membership_transfers.membership_transfer.new');

        $indebted = Member::factory()->createOne(['type' => Member::FORMER]);
        Account::factory()->createOne([
            'member_id' => $indebted->id,
            'account_attribute_id' => $credit->id,
            'balance' => '-250.00',
        ]);
        $withoutAccount = Member::factory()->createOne(['type' => Member::FORMER]);

        $this->assertNotContains(
            'membership_transfers/add/'.$indebted->id,
            $this->linkUrls($admin, $indebted),
        );
        $this->assertContains(
            'membership_transfers/add/'.$withoutAccount->id,
            $this->linkUrls($admin, $withoutAccount),
        );
    }

    /**
     * S vypnutým modulem financí se účet neukáže, ale dluh se pozná dál.
     *
     * `Member_Model::get_balance()` čte kreditní účet přímo a na modul se
     * neptá, takže dlužníkovi stará verze převod členství nenabídne ani
     * tehdy. Kdyby detail jednu hodnotu používal na obojí, vypadal by
     * dlužník s vypnutým modulem jako člen bez účtu — tedy bez dluhu.
     */
    public function test_with_finance_off_the_debt_still_refuses_the_transfer(): void
    {
        app(Settings::class)->set('finance_enabled', false);
        $admin = $this->userWith('members.view', 'members.edit', 'membership_transfers.membership_transfer.new');
        $indebted = Member::factory()->createOne(['type' => Member::FORMER]);
        Account::factory()->createOne([
            'member_id' => $indebted->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'balance' => '-250.00',
        ]);

        $this->actingAs($admin)->getJson('/app/v1/members/show/'.$indebted->id)
            ->assertJsonPath('data.account', null);
        $this->assertNotContains('membership_transfers/add/'.$indebted->id, $this->linkUrls($admin, $indebted));
    }

    /** Modul `ulogd` i samoregistrace se zahazují (kapitola 8, O5). */
    public function test_the_traffic_and_the_self_registration_are_off_for_good(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.traffic_enabled', false)
            ->assertJsonPath('data.total_traffic', null)
            ->assertJsonPath('data.settings.data.self_registration_enabled', false);
    }

    /**
     * Čtenář dostane jen export kontaktů — ten stará verze nabízí každému,
     * kdo smí vidět členy (`members.php:2127`). Nic, co něco mění, ne.
     */
    public function test_a_reader_gets_no_links_that_change_anything(): void
    {
        $member = Member::factory()->createOne();

        $links = (array) $this->detail($member)->json('data.member_links');

        $this->assertSame(
            ['export/vcard/'.$member->id],
            array_map(static fn (mixed $link): mixed => is_array($link) ? $link['url'] : null, $links),
        );
    }

    public function test_someone_who_may_edit_gets_the_way_to_the_form(): void
    {
        $member = Member::factory()->createOne();
        $admin = $this->userWith('members.view', 'members.edit');

        $links = (array) $this->actingAs($admin)->getJson('/app/v1/members/show/'.$member->id)
            ->json('data.member_links');

        $this->assertContains(
            'members/edit/'.$member->id,
            array_map(static fn (mixed $link): mixed => is_array($link) ? $link['url'] : null, $links),
        );
    }

    /** Dokud frontend výpisy neumí načítat sám, chodí i v detailu. */
    public function test_the_five_listings_still_travel_inside_the_detail(): void
    {
        app(Settings::class)->set('membership_interrupt_enabled', true);
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.users_grid._instance', 'Grid')
            ->assertJsonPath('data.contacts_grid._instance', 'Grid')
            ->assertJsonPath('data.membership_interrupts_grid._instance', 'Grid')
            ->assertJsonPath('data.redir_grid._instance', 'Grid')
            ->assertJsonPath('data.ticket_grid', '');
    }

    /**
     * Karta adresy na detailu si o obě adresy řekne sama
     * (`memberAddressCard.tsx`), takže má svou akci — ve staré verzi
     * `members/show_address_summary`.
     */
    public function test_the_two_addresses_of_a_member_have_an_address_of_their_own(): void
    {
        $town = Town::factory()->createOne(['town' => 'Slavičín', 'quarter' => null, 'zip_code' => '763 21']);
        $street = Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => $street->id,
            'street_number' => '123',
            'country_id' => Country::factory()->createOne(['country_name' => 'Česko']),
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $answer = $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/show_address_summary/'.$member->id);

        $answer->assertOk()
            ->assertJsonPath('data.connecting.address', 'Osvobození 123')
            ->assertJsonPath('data.connecting.address_point_id', $point->id)
            ->assertJsonPath('data.domicile', null)
            ->assertJsonPath('data.detail.sections.0.rows.0.value', 'Osvobození 123 Slavičín, 763 21 Česko');

        ContractSchema::assertMatches('page', (string) $answer->getContent());
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        $member = Member::factory()->createOne();

        ContractSchema::assertMatches('page', (string) $this->detail($member)->getContent());
    }

    /**
     * Souřadnice chodí v pořadí, ve kterém je mapa čte.
     *
     * Stará verze má v MySQL `POINT(gpsx, gpsy)`, kde `gpsx` je **šířka**
     * (`gps::degrees` ji vykresluje jako „N"), zatímco PostGIS v 4326 čeká
     * X = délka a import souřadnice prohazuje. Uloženo je tedy X = délka,
     * Y = šířka, a stránka chce `gpsx = ST_Y` — prohozené osy by každý
     * český bod poslaly z 49°N 17°E do Arabského moře.
     */
    public function test_the_coordinates_of_an_address_keep_the_order_the_map_reads(): void
    {
        $point = AddressPoint::factory()->createOne();
        DB::table('address_points')->where('id', $point->id)->update([
            'gps' => DB::raw('ST_SetSRID(ST_MakePoint(17.8733, 49.2619), 4326)'),
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $answer = $this->detail($member);

        $this->assertSame(49.2619, $answer->json('data.address_point_data.gpsx'));
        $this->assertSame(17.8733, $answer->json('data.address_point_data.gpsy'));
        $answer->assertJsonPath('data.address_point_data.map_query', '49.2619, 17.8733');
    }

    /**
     * Uživatel, který člena zavedl, patří **svému** členovi.
     *
     * Stará verze se na něj ptá právem s id člena toho uživatele
     * (`members.php:2396`), a protože členy zavádí správce, čtenář
     * s pouhým `users.view.own` o něm neví. Kdyby se ptalo prohlíženým
     * členem, dostal by na vlastní stránce záznam správce — a s právem na
     * aplikační heslo i to heslo v čitelné podobě.
     */
    public function test_the_user_who_entered_the_member_is_not_reached_by_the_own_right(): void
    {
        $viewer = $this->userWith('members.view', 'users.view.own', 'users.application_password.view.own');
        $member = Member::query()->findOrFail($viewer->member_id);
        $staff = User::factory()->createOne(['application_password' => 'heslo-spravce']);
        $member->update(['user_id' => $staff->id]);

        $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.member_user', null);
    }

    /** A kolegu od vlastního člena mu totéž právo ukáže. */
    public function test_the_own_right_reaches_the_user_of_the_same_member(): void
    {
        $viewer = $this->userWith('members.view', 'users.view.own');
        $member = Member::query()->findOrFail($viewer->member_id);
        $colleague = User::factory()->createOne(['member_id' => $member->id]);
        $member->update(['user_id' => $colleague->id]);

        $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id)
            ->assertJsonPath('data.member_user.data.id', $colleague->id);
    }

    /**
     * Na upozornění a bílou listinu stará verze id člena nepředává
     * (`members.php:2109` a `:2117`), takže `own` právo je neodemkne ani
     * na vlastní stránce — jedné produkční skupině udělené je.
     */
    public function test_the_notification_links_do_not_know_the_own_right(): void
    {
        app(Settings::class)->set('notification_enabled', true);
        $viewer = $this->userWith(
            'members.view',
            'notifications.member.new.own',
            'members_whitelists.whitelist.view.own',
        );
        $member = Member::query()->findOrFail($viewer->member_id);

        $own = $this->linkUrls($viewer, $member);
        $this->assertNotContains('notifications/member/'.$member->id, $own);
        $this->assertNotContains('members_whitelists/show_by_member/'.$member->id, $own);

        $plain = $this->userWith('members.view', 'notifications.member.new', 'members_whitelists.whitelist.view');
        $all = $this->linkUrls($plain, $member);
        $this->assertContains('notifications/member/'.$member->id, $all);
        $this->assertContains('members_whitelists/show_by_member/'.$member->id, $all);
    }

    /** Sdružení svůj kreditní účet na detailu nemá — ani když existuje. */
    public function test_the_association_is_left_out_of_the_finance_block(): void
    {
        $reader = $this->userWith('members.view');
        // Sdružení je člen s id 1, a ten už podle stavu sekvence může být
        // členem toho, kdo se dívá — vyrobit ho znovu by porušilo klíč.
        $association = Member::query()->find(Member::ASSOCIATION)
            ?? Member::factory()->createOne(['id' => Member::ASSOCIATION]);
        Account::factory()->createOne([
            'member_id' => $association->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'balance' => '1000.00',
        ]);

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$association->id)
            ->assertJsonPath('data.is_association', true)
            ->assertJsonPath('data.account', null)
            ->assertJsonPath('data.variable_symbols', null)
            ->assertJsonPath('data.entrance_fee_paid', null);
    }

    /** @return list<mixed> */
    private function linkUrls(User $viewer, Member $member): array
    {
        return array_values(array_map(
            static fn (mixed $link): mixed => is_array($link) ? $link['url'] : null,
            (array) $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id)->json('data.member_links'),
        ));
    }

    private function memberOfType(string $value, string $name): Member
    {
        $type = EnumType::factory()->createOne(['value' => $value]);

        return Member::factory()->createOne(['type' => $type->id, 'name' => $name]);
    }

    /** @return TestResponse<JsonResponse> */
    private function detail(Member $member): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/show/'.$member->id);
    }
}
