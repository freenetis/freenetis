<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\EnumType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Translation;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsTableFields;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/tickets` — the tickets of a member.
 */
class MemberTicketControllerTest extends TestCase
{
    use AssertsTableFields;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set('ticket_system_enabled', true);
    }

    public function test_it_waits_for_the_ticket_module(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('ticket_system_enabled', false);

        $this->listing($member, '?lang=cs')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tikety tahle instalace nevede.');
    }

    /** This listing asks for a right of its own, unlike the others on the page. */
    public function test_the_right_to_the_member_is_not_enough(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/tickets')
            ->assertForbidden();
    }

    public function test_it_lists_the_tickets_of_that_member_newest_first(): void
    {
        $member = Member::factory()->createOne();

        foreach (['2024-01-01', '2026-01-01', '2025-01-01'] as $day) {
            Ticket::factory()->createOne([
                'member_id' => $member->id,
                'title' => 'Tiket '.$day,
                'create_date' => $day.' 10:00:00',
            ]);
        }
        Ticket::factory()->createOne(['title' => 'Cizí']);

        $answer = $this->listing($member);

        $answer->assertOk()->assertJsonCount(3, 'data');
        $this->assertSame(
            ['Tiket 2026-01-01', 'Tiket 2025-01-01', 'Tiket 2024-01-01'],
            array_map(
                static fn (mixed $row): mixed => is_array($row) ? $row['title'] : null,
                (array) $answer->json('data'),
            ),
        );
    }

    /** The title is the first thing the subject cell shows. */
    public function test_a_ticket_brings_its_title_and_its_comment(): void
    {
        $member = Member::factory()->createOne();
        Ticket::factory()->createOne([
            'member_id' => $member->id,
            'title' => 'Nejde internet',
            'comment' => 'Od včerejška',
        ]);

        $this->listing($member)
            ->assertJsonPath('data.0.title', 'Nejde internet')
            ->assertJsonPath('data.0.comment', 'Od včerejška');
    }

    public function test_it_names_the_kind_of_ticket_in_the_readers_language(): void
    {
        $member = Member::factory()->createOne();
        $type = EnumType::factory()->createOne(['value' => 'Fault']);
        Translation::factory()->createOne([
            'original_term' => 'Fault',
            'translated_term' => 'Porucha',
            'lang' => 'cs',
        ]);
        Ticket::factory()->createOne(['member_id' => $member->id, 'type' => $type->id]);

        $this->listing($member, '?lang=cs')->assertJsonPath('data.0.type_name', 'Porucha');
    }

    public function test_every_field_a_row_carries_is_one_the_page_may_offer(): void
    {
        $member = Member::factory()->createOne();
        Ticket::factory()->createOne(['member_id' => $member->id]);

        $this->assertFieldsDescribeTheRows($this->listing($member));
    }

    public function test_it_searches_the_title_and_the_comment(): void
    {
        $member = Member::factory()->createOne();
        Ticket::factory()->createOne(['member_id' => $member->id, 'title' => 'Nejde internet']);
        Ticket::factory()->createOne(['member_id' => $member->id, 'title' => 'Výměna routeru']);

        $this->listing($member, '?filter[search]=router')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Výměna routeru');
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view', 'ticket_system.ticket.view'))
            ->getJson('/app/v1/members/9999/tickets')
            ->assertNotFound();
    }

    /**
     * The right to the listing comes before the module, so a reader who
     * may not see tickets at all is not told which modules this
     * installation runs.
     */
    public function test_a_reader_without_the_ticket_right_is_not_told_about_the_module(): void
    {
        $member = Member::factory()->createOne();

        app(Settings::class)->set('ticket_system_enabled', false);

        $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'/tickets?lang=cs')
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    /**
     * One right stands behind editing a ticket, commenting on it and
     * changing its state, because that is the one the old version asks
     * (`members.php:1650`).
     */
    public function test_it_says_what_may_be_done_with_a_ticket(): void
    {
        $member = Member::factory()->createOne();
        $editor = $this->userWith(
            'members.view',
            'ticket_system.ticket.view',
            'ticket_system.ticket.edit',
        );

        $this->actingAs($editor)
            ->getJson('/app/v1/members/'.$member->id.'/tickets')
            ->assertJsonPath('meta.abilities.edit', true)
            ->assertJsonPath('meta.abilities.add', false);
    }

    public function test_a_reader_who_may_only_look_is_offered_nothing(): void
    {
        $this->listing(Member::factory()->createOne())
            ->assertJsonPath('meta.abilities.add', false)
            ->assertJsonPath('meta.abilities.edit', false);
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(Member $member, string $query = ''): TestResponse
    {
        return $this->actingAs($this->userWith('members.view', 'ticket_system.ticket.view'))
            ->getJson('/app/v1/members/'.$member->id.'/tickets'.$query);
    }
}
