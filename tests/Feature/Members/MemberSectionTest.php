<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Contact;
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

    public function test_a_section_has_the_shape_the_frontend_has_frozen(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id]);

        ContractSchema::assertMatches('page', (string) $this->section($member, 'users')->getContent());
    }

    /** @return TestResponse<JsonResponse> */
    private function section(Member $member, string $name): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/show/'.$member->id.'/'.$name);
    }
}
