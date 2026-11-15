<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Contact;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\Translation;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsTableFields;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/contacts` — the contacts of a member,
 * which are the contacts of their main user.
 */
class MemberContactControllerTest extends TestCase
{
    use AssertsTableFields;
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_forbids_a_reader_who_may_not_see_the_member(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())
            ->getJson('/app/v1/members/'.$member->id.'/contacts')
            ->assertForbidden();
    }

    public function test_a_member_with_no_main_user_has_no_contacts(): void
    {
        $member = Member::factory()->createOne();
        $this->contactOf(User::factory()->createOne(), Contact::PHONE, '777111222');

        $this->listing($member)->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * The kind first, then the value as it is **stored**. The prefix of a
     * number is not part of what it sorts by, which is why the two travel
     * separately.
     */
    public function test_it_orders_by_the_kind_and_then_the_stored_value(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        $this->contactOf($owner, Contact::PHONE, '777222111', '+1');
        $this->contactOf($owner, Contact::EMAIL, 'b@example.com');
        $this->contactOf($owner, Contact::PHONE, '777111222', '+420');
        $this->contactOf($owner, Contact::EMAIL, 'a@example.com');

        $rows = (array) $this->listing($member)->json('data');

        $this->assertSame(
            ['a@example.com', 'b@example.com', '777111222', '777222111'],
            array_map(static fn (mixed $row): mixed => is_array($row) ? $row['value'] : null, $rows),
        );
    }

    public function test_every_field_a_row_carries_is_one_the_page_may_offer(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $this->contactOf($owner, Contact::PHONE, '777111222', '+420', 'volat večer');

        $this->assertFieldsDescribeTheRows($this->listing($member));
    }

    public function test_the_country_code_travels_beside_the_number(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $this->contactOf($owner, Contact::PHONE, '777111222', '+420');

        $this->listing($member)
            ->assertJsonPath('data.0.value', '777111222')
            ->assertJsonPath('data.0.country_code', '+420');
    }

    public function test_it_names_the_kind_of_contact_in_the_readers_language(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $type = EnumType::factory()->createOne(['value' => 'Phone']);
        Translation::factory()->createOne([
            'original_term' => 'Phone',
            'translated_term' => 'Telefon',
            'lang' => 'cs',
        ]);
        $this->contactOf($owner, (int) $type->id, '777111222');

        $this->listing($member, '?lang=cs')->assertJsonPath('data.0.type_name', 'Telefon');
    }

    public function test_the_note_beside_a_contact_comes_from_the_pivot(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $this->contactOf($owner, Contact::PHONE, '777111222', null, 'volat večer');

        $this->listing($member)->assertJsonPath('data.0.comment', 'volat večer');
    }

    public function test_it_searches_the_value(): void
    {
        $member = Member::factory()->createOne();
        $owner = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $this->contactOf($owner, Contact::PHONE, '777111222');
        $this->contactOf($owner, Contact::PHONE, '608999888');

        $this->listing($member, '?filter[search]=608')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.value', '608999888');
    }

    private function contactOf(
        User $user,
        int $type,
        string $value,
        ?string $countryCode = null,
        ?string $comment = null,
    ): void {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);

        DB::table('users_contacts')->insert([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'mail_redirection' => false,
            'comment' => $comment,
        ]);

        if ($countryCode === null) {
            return;
        }

        DB::table('contacts_countries')->insert([
            'contact_id' => $contact->id,
            'country_id' => Country::factory()->createOne(['country_code' => $countryCode])->id,
        ]);
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view', 'ticket_system.ticket.view'))
            ->getJson('/app/v1/members/9999/contacts')
            ->assertNotFound();
    }

    /**
     * Writing to a contact waits for the module that can send: an e-mail
     * for e-mail, a message for SMS.
     */
    public function test_sending_to_a_contact_waits_for_the_module_that_sends(): void
    {
        $member = Member::factory()->createOne();
        $sender = $this->userWith('members.view', 'email_queues.email_queue.edit', 'sms.edit');

        app(Settings::class)->set('email_enabled', false);
        app(Settings::class)->set('sms_enabled', true);

        $this->actingAs($sender)
            ->getJson('/app/v1/members/'.$member->id.'/contacts')
            ->assertJsonPath('meta.abilities.send_email', false)
            ->assertJsonPath('meta.abilities.send_sms', true);

        app(Settings::class)->set('email_enabled', true);

        $this->actingAs($sender)
            ->getJson('/app/v1/members/'.$member->id.'/contacts')
            ->assertJsonPath('meta.abilities.send_email', true);
    }

    public function test_it_says_what_may_be_done_with_a_contact(): void
    {
        $member = Member::factory()->createOne();
        $editor = $this->userWith(
            'members.view',
            'users.additional_contacts.new',
            'users.additional_contacts.edit',
        );

        $this->actingAs($editor)
            ->getJson('/app/v1/members/'.$member->id.'/contacts')
            ->assertJsonPath('meta.abilities.add', true)
            ->assertJsonPath('meta.abilities.edit', true)
            ->assertJsonPath('meta.abilities.delete', false);
    }

    public function test_a_reader_who_may_only_look_is_offered_nothing(): void
    {
        $this->listing(Member::factory()->createOne())
            ->assertJsonPath('meta.abilities.add', false)
            ->assertJsonPath('meta.abilities.edit', false)
            ->assertJsonPath('meta.abilities.delete', false)
            ->assertJsonPath('meta.abilities.send_email', false)
            ->assertJsonPath('meta.abilities.send_sms', false);
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(Member $member, string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/contacts'.$query);
    }
}
