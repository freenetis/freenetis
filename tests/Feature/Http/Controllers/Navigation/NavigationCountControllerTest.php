<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Navigation;

use App\Models\Affiliation;
use App\Models\Enums\TicketState;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/navigation/counts`, the numbers beside the menu items.
 */
class NavigationCountControllerTest extends TestCase
{
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::TicketSystem->setting(), true);
    }

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->getJson('/app/v1/navigation/counts')->assertUnauthorized();
    }

    public function test_a_reader_with_no_right_gets_no_count(): void
    {
        $this->member(['type' => Affiliation::APPLICANT]);

        $this->counts($this->userWith())->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_it_counts_the_applicants_for_a_reader_who_may_list_members(): void
    {
        $reader = $this->userWith('members.view');
        $this->member(['type' => Affiliation::APPLICANT]);
        $this->member(['type' => Affiliation::APPLICANT]);

        $this->counts($reader)->assertExactJson(['data' => [
            ['name' => 'registered_applicants', 'count' => 2],
        ]]);
    }

    /** The number is of the rows the listing has: who applies to two operators is approved by each. */
    public function test_an_applicant_of_two_operators_is_two_applications(): void
    {
        $this->affiliate($this->member(['type' => Affiliation::APPLICANT]), ['type' => Affiliation::APPLICANT], Operator::factory()->createOne());

        $this->counts($this->userWith('members.view'))->assertJsonPath('data.0.count', 2);
    }

    public function test_a_reader_who_may_see_only_their_own_member_gets_no_count_of_applicants(): void
    {
        $this->member(['type' => Affiliation::APPLICANT]);

        $this->counts($this->userWith('members.view.own'))->assertExactJson(['data' => []]);
    }

    public function test_an_archived_applicant_is_not_counted(): void
    {
        $this->member(['type' => Affiliation::APPLICANT, 'deleted_at' => now()]);

        $this->counts($this->userWith('members.view'))->assertExactJson(['data' => [
            ['name' => 'registered_applicants', 'count' => 0],
        ]]);
    }

    public function test_it_counts_the_former_members_past_the_limit_for_a_reader_who_may_delete_members(): void
    {
        $reader = $this->userWith('members.delete');
        app(Settings::class)->set('member_former_limit_years', 5);
        $this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYears(6)]);
        $this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYears(5)]);
        $this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYears(4)]);
        $this->member(['type' => Affiliation::FORMER, 'leaving_date' => null]);
        $this->member(['type' => Affiliation::APPLICANT, 'leaving_date' => now()->subYears(9)]);
        $this->affiliate($this->member(['type' => Affiliation::FORMER, 'leaving_date' => now()->subYears(6)]), ['type' => 2], Operator::factory()->createOne());

        $this->counts($reader)->assertExactJson(['data' => [
            ['name' => 'former_members', 'count' => 2, 'tone' => 'danger'],
        ]]);
    }

    public function test_it_counts_the_unfinished_tickets_and_those_assigned_to_the_reader(): void
    {
        $reader = $this->userWith('ticket_system.ticket.view');
        Ticket::factory()->createOne(['state' => TicketState::New])->assignees()->attach($reader);
        Ticket::factory()->createOne(['state' => TicketState::New, 'user_id' => null])->assignees()->attach($reader);
        Ticket::factory()->createOne(['state' => TicketState::Waiting])->assignees()->attach(User::factory()->createOne());
        Ticket::factory()->createOne(['state' => TicketState::Done])->assignees()->attach($reader);
        Ticket::factory()->createOne(['state' => TicketState::InProgress, 'deleted_at' => now()])->assignees()->attach($reader);

        $this->counts($reader)->assertExactJson(['data' => [
            ['name' => 'my_unfinished_tickets', 'count' => 2, 'tone' => 'danger'],
            ['name' => 'unfinished_tickets', 'count' => 3, 'tone' => 'danger'],
        ]]);
    }

    public function test_the_tickets_are_not_counted_while_their_module_is_off(): void
    {
        app(Settings::class)->set(Module::TicketSystem->setting(), false);

        $this->counts($this->userWith('ticket_system.ticket.view'))->assertExactJson(['data' => []]);
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $reader = $this->userWith('members.view', 'members.delete', 'ticket_system.ticket.view');

        ContractSchema::assertMatches('app/navigationCounts', $this->counts($reader)->getContent());
    }

    /** @return TestResponse<JsonResponse> */
    private function counts(User $reader): TestResponse
    {
        return $this->actingAs($reader)->getJson('/app/v1/navigation/counts');
    }
}
