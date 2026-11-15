<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Contact;
use App\Models\Country;
use App\Models\Device;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Fee;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\MembersFee;
use App\Models\MembershipInterrupt;
use App\Models\MembersWhitelist;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Settings\Settings;
use App\Support\StringKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * Pět výpisů detailu člena, každý na své adrese.
 */
class MemberSectionTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_without_the_permission_a_section_is_refused(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())
            ->getJson('/app/v1/members/show/'.$member->id.'/users')
            ->assertForbidden();
    }

    public function test_the_users_of_a_member_are_their_own_page(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Novák']);

        $this->section($member, 'users')
            ->assertOk()
            ->assertJsonPath('data.table.data.id', 'members-show-users-grid')
            ->assertJsonPath('data.table.data.datasource.0.id', $user->id)
            ->assertJsonPath('data.table.data.datasource.0.surname', 'Novák');
    }

    /**
     * Výpis v detailu a výpis na své adrese jsou tentýž výpis.
     *
     * Deklarace je jedna (`MemberSections`); kdyby ji každý volající
     * popisoval po svém, lišily by se sloupce podle toho, odkud se
     * stránka zeptala — a na tom je celý rozpad postavený.
     */
    public function test_the_section_says_the_same_as_the_one_inside_the_detail(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'surname' => 'Novák']);
        $reader = $this->userWith('members.view', 'users.view');

        $alone = $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/users')
            ->json('data.table.data');
        $inside = $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id)
            ->json('data.users_grid.data');

        $this->assertIsArray($alone);
        $this->assertIsArray($inside);
        $this->assertSame($alone['fields'] ?? null, $inside['fields'] ?? null);
        $this->assertSame($alone['datasource'] ?? null, $inside['datasource'] ?? null);
    }

    public function test_the_contacts_of_the_main_user_carry_the_name_of_their_kind(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        EnumType::factory()->createOne(['id' => Contact::EMAIL, 'value' => 'E-mail']);
        $contact = Contact::factory()->createOne(['type' => Contact::EMAIL, 'value' => 'jan@example.org']);
        DB::table('users_contacts')->insert([
            'user_id' => $owner->id,
            'contact_id' => $contact->id,
            'mail_redirection' => false,
            'comment' => 'pracovní',
        ]);

        $this->section($member, 'contacts')
            ->assertOk()
            ->assertJsonPath('data.table.data.datasource.0.value', 'jan@example.org')
            ->assertJsonPath('data.table.data.datasource.0.type_name', 'E-mail')
            ->assertJsonPath('data.table.data.datasource.0.comment', 'pracovní');
    }

    /** Tikety jsou modul: bez něj výpis neexistuje, ne že je prázdný. */
    public function test_the_tickets_wait_for_their_module(): void
    {
        $member = Member::factory()->createOne();
        $reader = $this->userWith('members.view', 'ticket_system.ticket.view');

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/tickets')
            ->assertStatus(403)
            ->assertJsonPath('_view.name', 'statesbox');

        app(Settings::class)->set('ticket_system_enabled', true);

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/tickets')
            ->assertOk()
            ->assertJsonPath('data.table.data.id', 'members-show-tickets-grid');
    }

    public function test_the_tickets_of_a_member_are_the_last_five(): void
    {
        app(Settings::class)->set('ticket_system_enabled', true);
        $member = Member::factory()->createOne();
        $type = EnumType::factory()->createOne(['value' => 'Porucha']);

        foreach (range(1, 6) as $day) {
            Ticket::factory()->createOne([
                'member_id' => $member->id,
                'type' => $type->id,
                'create_date' => now()->subDays($day),
            ]);
        }

        $reader = $this->userWith('members.view', 'ticket_system.ticket.view');
        $answer = $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/tickets');

        $answer->assertJsonCount(5, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.type', 'Porucha');
    }

    /** Stav tiketu se mění v okně nad stránkou — stará verze taky. */
    public function test_the_state_of_a_ticket_opens_a_window(): void
    {
        app(Settings::class)->set('ticket_system_enabled', true);
        $member = Member::factory()->createOne();
        Ticket::factory()->createOne(['member_id' => $member->id]);
        $reader = $this->userWith('members.view', 'ticket_system.ticket.view');

        $fields = (array) $this->actingAs($reader)
            ->getJson('/app/v1/members/show/'.$member->id.'/tickets')
            ->json('data.table.data.fields');

        $state = array_values(array_filter(
            $fields,
            static fn (mixed $field): bool => is_array($field) && ($field['name'] ?? null) === 'state',
        ));

        $field = StringKeys::of((array) ($state[0] ?? []));
        $args = StringKeys::of((array) ($field['args'] ?? []));

        $this->assertSame('ticket_system/change_ticket_state', $field['modal'] ?? null);
        $this->assertSame(['id', 'Change ticket state'], $args['modal'] ?? null);
    }

    public function test_the_interrupts_wait_for_their_setting(): void
    {
        $member = Member::factory()->createOne();

        $this->section($member, 'membership_interrupts')->assertStatus(403);

        app(Settings::class)->set('membership_interrupt_enabled', true);

        $this->section($member, 'membership_interrupts')->assertOk();
    }

    public function test_an_interrupt_shows_the_period_of_its_fee(): void
    {
        app(Settings::class)->set('membership_interrupt_enabled', true);
        $member = Member::factory()->createOne();
        $fee = MembersFee::factory()->createOne([
            'member_id' => $member->id,
            'fee_id' => Fee::factory(),
            'activation_date' => '2026-01-01',
            'deactivation_date' => '2026-06-30',
        ]);
        MembershipInterrupt::factory()->createOne([
            'member_id' => $member->id,
            'members_fee_id' => $fee->id,
            'comment' => 'Odjezd do ciziny',
        ]);

        $this->section($member, 'membership_interrupts')
            ->assertJsonPath('data.table.data.datasource.0.from', '2026-01-01')
            ->assertJsonPath('data.table.data.datasource.0.to', '2026-06-30')
            ->assertJsonPath('data.table.data.datasource.0.comment', 'Odjezd do ciziny');
    }

    public function test_the_redirections_wait_for_their_setting(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('redirection_enabled', false);
        $this->section($member, 'redirections')->assertStatus(403);

        app(Settings::class)->set('redirection_enabled', true);
        $this->section($member, 'redirections')->assertOk();
    }

    /** Adresa člena i ta, ke které vede přes zařízení jeho uživatele. */
    public function test_both_ways_to_an_address_of_the_member_are_listed(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id]);
        $iface = Iface::factory()->createOne([
            'device_id' => Device::factory()->createOne(['user_id' => $user->id])->id,
        ]);

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.2']);
        IpAddress::factory()->createOne(['ip_address' => '10.0.0.3']);

        $answer = $this->section($member, 'redirections');

        $answer->assertJsonCount(2, 'data.table.data.datasource');
        $this->assertSame(
            ['10.0.0.1', '10.0.0.2'],
            array_map(
                static fn (mixed $row): mixed => is_array($row) ? $row['ip_address'] : null,
                (array) $answer->json('data.table.data.datasource'),
            ),
        );
    }

    /**
     * Adresa může nést víc zpráv; stará verze z nich ukázala náhodnou,
     * tady vyhrává ta, kterou jmenuje její vlastní řazení — zpráva, která
     * se ruší sama.
     */
    public function test_an_address_with_two_messages_shows_the_one_that_cancels_itself(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        foreach ([['Upomínka', 0], ['Zrušení', 1]] as [$name, $selfCancel]) {
            $message = Message::factory()->createOne(['name' => $name, 'self_cancel' => $selfCancel]);
            DB::table('messages_ip_addresses')->insert([
                'message_id' => $message->id,
                'ip_address_id' => $address->id,
            ]);
        }

        $this->section($member, 'redirections')
            ->assertJsonCount(1, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.datasource.0.message', 'Zrušení');
    }

    /**
     * Zprávu na adrese pozná frontend podle `type`, ne podle `message`.
     *
     * `message_field` se ptá nejdřív na `type`, a když ho nenajde,
     * napíše „žádné přesměrování" a na `message` se už nepodívá
     * (`callbacks/mail.tsx:194`) — pod jiným jménem by tedy celá záložka
     * tvrdila, že člen přesměrování nemá.
     */
    public function test_the_kind_of_the_message_travels_under_the_name_the_page_reads(): void
    {
        $member = Member::factory()->createOne();
        $address = IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);
        $message = Message::factory()->createOne(['name' => 'Upomínka', 'type' => Message::DEBTOR]);
        DB::table('messages_ip_addresses')->insert([
            'message_id' => $message->id,
            'ip_address_id' => $address->id,
        ]);

        $this->section($member, 'redirections')
            ->assertJsonPath('data.table.data.datasource.0.type', Message::DEBTOR)
            ->assertJsonPath('data.table.data.datasource.0.message', 'Upomínka');
    }

    /**
     * Zrušit přesměrování jde i u adresy, ke které se vede přes zařízení.
     *
     * `cancel_redirection_of_member` chce v řádku `member_id`
     * (`callbacks/member.tsx:267`), a na adrese, která patří členovi přes
     * uživatele jeho zařízení, je prázdné — v kopii produkce u 6606
     * z 11336 adres. Stará verze proto dosazuje člena, jehož stránka to
     * je, ne vlastníka adresy.
     */
    public function test_an_address_reached_through_a_device_still_names_the_member(): void
    {
        $member = Member::factory()->createOne();
        $user = User::factory()->createOne(['member_id' => $member->id]);
        $iface = Iface::factory()->createOne([
            'device_id' => Device::factory()->createOne(['user_id' => $user->id])->id,
        ]);
        $address = IpAddress::factory()->createOne(['iface_id' => $iface->id, 'ip_address' => '10.0.0.2']);

        $this->assertNull($address->member_id);

        $reader = $this->userWith('members.view', 'redirect.delete', 'messages.member.view');

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/redirections')
            ->assertJsonPath('data.table.data.datasource.0.member_id', $member->id)
            ->assertJsonPath('data.table.data.datasource.0.ip_address_id', $address->id);
    }

    /**
     * Odkaz na adresu nesmí záviset na právu na náhled přesměrování.
     *
     * `ip_address_field` skládá odkaz z `ip_address_id`, a to se do
     * řádku dostávalo jen díky sloupci s náhledem, který je za
     * `messages.member.view`.
     */
    public function test_the_address_links_even_without_the_right_to_the_preview(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $row = $this->section($member, 'redirections')->json('data.table.data.datasource.0');

        $this->assertIsArray($row);
        $this->assertArrayHasKey('ip_address_id', $row);
    }

    public function test_a_permanent_whitelist_wins_over_a_temporary_one(): void
    {
        $member = Member::factory()->createOne();
        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        foreach ([false, true] as $permanent) {
            MembersWhitelist::factory()->createOne([
                'member_id' => $member->id,
                'permanent' => $permanent,
                'since' => now()->subDay(),
                'until' => now()->addDay(),
            ]);
        }

        $this->section($member, 'redirections')
            ->assertJsonPath('data.table.data.datasource.0.whitelisted', 1);
    }

    /** Výpis přesměrování stránkuje — i ten vložený v detailu. */
    public function test_the_embedded_redirections_are_paged_like_the_section(): void
    {
        $member = Member::factory()->createOne();

        foreach (range(1, 3) as $last) {
            IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.'.$last]);
        }

        $detail = $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/show/'.$member->id)
            ->json('data.redir_grid.data');

        $this->assertIsArray($detail);
        $paginator = StringKeys::of((array) ($detail['paginator'] ?? []));
        $this->assertSame(3, $paginator['total_items'] ?? null);
        $this->assertSame(
            ['10.0.0.1', '10.0.0.2', '10.0.0.3'],
            array_map(
                static fn (mixed $row): mixed => is_array($row) ? $row['ip_address'] : null,
                (array) $detail['datasource'],
            ),
        );
    }

    /** Titulek tiketu je to první, co buňka „Předmět/komentář" ukáže. */
    public function test_a_ticket_brings_its_title(): void
    {
        app(Settings::class)->set('ticket_system_enabled', true);
        $member = Member::factory()->createOne();
        Ticket::factory()->createOne([
            'member_id' => $member->id,
            'title' => 'Nejde internet',
            'comment' => 'Od včerejška',
        ]);
        $reader = $this->userWith('members.view', 'ticket_system.ticket.view');

        $row = $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/tickets')
            ->json('data.table.data.datasource.0');

        $this->assertIsArray($row);
        $this->assertSame('Nejde internet', $row['title'] ?? null);
    }

    /** K číslu patří předvolba státu, jinak na ni nemíří ani „Pošli SMS". */
    public function test_a_contact_carries_the_country_code_of_its_number(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $contact = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777111222']);
        $country = Country::factory()->createOne(['country_code' => '+420']);
        DB::table('users_contacts')->insert([
            'user_id' => $owner->id,
            'contact_id' => $contact->id,
            'mail_redirection' => false,
        ]);
        DB::table('contacts_countries')->insert([
            'contact_id' => $contact->id,
            'country_id' => $country->id,
        ]);

        $this->section($member, 'contacts')
            ->assertJsonPath('data.table.data.datasource.0.value', '+420777111222');
    }

    public function test_a_section_has_the_shape_the_frontend_has_frozen(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id]);

        ContractSchema::assertMatches('page', (string) $this->section($member, 'users')->getContent());
    }

    /**
     * Vedlejší uživatel s právem `own` o čtyři akce přijít nesmí.
     *
     * Hlavního uživatele chce stará verze jen u „přidat uživatele"
     * (`members.php:1762`) a u „upravit" (`:1851`); u zobrazení, smazání,
     * zařízení a prací se ptá jen právem s id člena. V produkci je
     * `view_own` na uživatele uděleno dvěma skupinám, na zařízení čtyřem
     * a `works×edit_own` jedenácti.
     */
    public function test_a_side_user_keeps_the_actions_the_old_version_does_not_gate_on_the_main_user(): void
    {
        app(Settings::class)->set('approval_enabled', true);
        app(Settings::class)->set('works_enabled', true);
        $viewer = $this->userWith(
            'members.view',
            'users.view.own',
            'users.edit.own',
            'users.delete.own',
            'devices.view.own',
            'works.work.edit.own',
            'users.new.own',
        );
        $viewer->update(['type' => UserKind::Other]);
        $member = Member::query()->findOrFail($viewer->member_id);

        $answer = $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id.'/users');
        $actions = (array) $answer->json('data.table.data.datasource.0.actions');

        $this->assertSame(
            ['users/show', 'users/delete', 'devices/show_by_user', 'works/show_by_user'],
            array_map(
                static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                    ? dirname($action['url'])
                    : '',
                array_values($actions),
            ),
        );
        $answer->assertJsonCount(0, 'data.table.data.buttons');
    }

    /** Hlavní uživatel téhož člena dostane navíc „upravit" i tlačítko. */
    public function test_the_main_user_of_the_member_may_also_add_and_edit(): void
    {
        $viewer = $this->userWith('members.view', 'users.view.own', 'users.edit.own', 'users.new.own');
        $viewer->update(['type' => UserKind::MainUser]);
        $member = Member::query()->findOrFail($viewer->member_id);

        $answer = $this->actingAs($viewer)->getJson('/app/v1/members/show/'.$member->id.'/users');

        $this->assertSame(
            ['users/show', 'users/edit'],
            array_map(
                static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                    ? dirname($action['url'])
                    : '',
                (array) $answer->json('data.table.data.datasource.0.actions'),
            ),
        );
        $answer->assertJsonPath('data.table.data.buttons.0.uri', 'users/add/'.$member->id);
    }

    /**
     * Nad tisícem adres stará verze aktivaci přesměrování nenabízí
     * (`members.php:1984`) — hromadná akce nad takovým počtem je tam
     * rovnou zakázaná.
     */
    public function test_the_activation_of_a_redirection_stops_at_a_thousand_addresses(): void
    {
        $member = Member::factory()->createOne();
        $reader = $this->userWith('members.view', 'redirect.new');

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.0.0.1']);

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/redirections')
            ->assertJsonPath('data.table.data.buttons.0.uri', 'redirect/activate_to_member/'.$member->id);

        $rows = [];
        foreach (range(2, 999) as $last) {
            $rows[] = [
                'member_id' => $member->id,
                'ip_address' => '10.'.intdiv($last, 256).'.'.($last % 256).'.1',
            ];
        }
        DB::table('ip_addresses')->insert($rows);

        // Mez je ostrá: devětset devadesát devět adres tlačítko ještě má,
        // tisíc už ne (`$total_ips < 1000`).
        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/redirections')
            ->assertJsonPath('data.table.data.buttons.0.uri', 'redirect/activate_to_member/'.$member->id);

        IpAddress::factory()->createOne(['member_id' => $member->id, 'ip_address' => '10.9.9.9']);

        $this->actingAs($reader)->getJson('/app/v1/members/show/'.$member->id.'/redirections')
            ->assertJsonCount(0, 'data.table.data.buttons');
    }

    /**
     * Kontakty jdou po druhu a v něm po hodnotě, jak je stará verze řadí
     * (`ORDER BY c.type, c.value`, `models/contact.php`) — a hodnotou se
     * myslí ta uložená, ne ta s předvolbou.
     */
    public function test_the_contacts_are_ordered_by_their_kind_and_value(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        $numbers = [
            [Contact::PHONE, '777222111', '+1'],
            [Contact::EMAIL, 'b@example.com', null],
            [Contact::PHONE, '777111222', '+420'],
            [Contact::EMAIL, 'a@example.com', null],
        ];

        foreach ($numbers as [$type, $value, $code]) {
            $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);
            DB::table('users_contacts')->insert([
                'user_id' => $owner->id,
                'contact_id' => $contact->id,
                'mail_redirection' => false,
            ]);

            if ($code === null) {
                continue;
            }

            DB::table('contacts_countries')->insert([
                'contact_id' => $contact->id,
                'country_id' => Country::factory()->createOne(['country_code' => $code])->id,
            ]);
        }

        // Předvolby jsou schválně takové, že obě pořadí nesouhlasí: podle
        // uložené hodnoty je `777111222` první, podle vypsané s předvolbou
        // by první bylo `+1777222111`.
        $this->assertSame(
            ['a@example.com', 'b@example.com', '+420777111222', '+1777222111'],
            array_map(
                static fn (mixed $row): mixed => is_array($row) ? $row['value'] : null,
                (array) $this->section($member, 'contacts')->json('data.table.data.datasource'),
            ),
        );
    }

    /** @return TestResponse<JsonResponse> */
    private function section(Member $member, string $name): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/show/'.$member->id.'/'.$name);
    }
}
