<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Models\Enums\TicketState;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Translation;
use App\Models\User;
use App\Support\Modules\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}/tickets`, the tickets of a member.
 */
class MemberTicketControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enable(Module::TicketSystem);
    }

    /** This listing asks for a right of its own, unlike the users and the contacts of the page. */
    public function test_the_right_to_the_member_is_not_enough(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith('members.view'))->assertForbidden();
    }

    public function test_the_right_to_tickets_is_not_enough_without_the_member(): void
    {
        $this->read($this->listingWith(1), reader: $this->userWith('ticket_system.ticket.view'))->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->read('/app/v1/members/9999/tickets')->assertNotFound();
    }

    public function test_a_reader_with_the_right_is_told_there_is_no_such_thing_while_the_module_is_off(): void
    {
        $uri = $this->listingWith(1);
        $this->disable(Module::TicketSystem);

        $this->read($uri, 'lang=cs')->assertNotFound()->assertExactJson(['message' => 'Záznam neexistuje.']);
    }

    /** The right comes before the module, so a reader without it does not learn which modules the installation runs. */
    public function test_a_reader_without_the_right_is_not_told_about_the_module(): void
    {
        $uri = $this->listingWith(1);
        $this->disable(Module::TicketSystem);

        $this->read($uri, 'lang=cs', $this->userWith('members.view'))
            ->assertForbidden()
            ->assertExactJson(['message' => 'K tomuhle nemáte oprávnění.']);
    }

    public function test_it_lists_the_tickets_of_that_member_newest_first(): void
    {
        $member = Member::factory()->createOne();

        foreach (['2024-01-01', '2026-01-01', '2025-01-01'] as $day) {
            $this->ticketOf($member, ['title' => 'Tiket '.$day, 'create_date' => $day.' 10:00:00']);
        }
        Ticket::factory()->createOne(['title' => 'Cizí']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.default_sort', ['-create_date', '-id']);

        $this->assertSame(
            ['Tiket 2026-01-01', 'Tiket 2025-01-01', 'Tiket 2024-01-01'],
            $this->column($answer, 'title'),
        );
    }

    public function test_the_description_is_text_not_the_html_it_is_stored_as(): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, ['comment' => '<b>Nejde</b> internet<br/>ping &lt; 5']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets');

        $this->assertSame(["Nejde internet\nping < 5"], $this->column($answer, 'comment'));
    }

    public function test_two_tickets_of_one_moment_come_newest_id_first(): void
    {
        $member = Member::factory()->createOne();
        $older = $this->ticketOf($member, ['create_date' => '2026-01-01 10:00:00']);
        $newer = $this->ticketOf($member, ['create_date' => '2026-01-01 10:00:00']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets');

        $this->assertSame([$newer->id, $older->id], $this->column($answer, 'id'));
    }

    /** @param  list<string>  $expected  the titles in the order the sort gives */
    #[DataProvider('sorts')]
    public function test_it_sorts_by_every_column_that_says_it_may_be_sorted(string $sort, array $expected): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, [
            'title' => 'b', 'state' => TicketState::Done, 'type' => 30, 'priority' => 2, 'create_date' => '2025-03-01 08:00:00',
        ]);
        $this->ticketOf($member, [
            'title' => 'c', 'state' => TicketState::New, 'type' => 10, 'priority' => 3, 'create_date' => '2025-01-01 08:00:00',
        ]);
        $this->ticketOf($member, [
            'title' => 'a', 'state' => TicketState::Planned, 'type' => 20, 'priority' => 1, 'create_date' => '2025-02-01 08:00:00',
        ]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets', 'sort='.$sort);

        $this->assertSame($expected, $this->column($answer, 'title'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'id' => ['id', ['b', 'c', 'a']],
            'id descending' => ['-id', ['a', 'c', 'b']],
            'state' => ['state', ['c', 'a', 'b']],
            // The kind is a translated text, so it is ordered by the id of the kind it stands for.
            'kind' => ['type_name', ['c', 'a', 'b']],
            'kind descending' => ['-type_name', ['b', 'a', 'c']],
            'title' => ['title', ['a', 'b', 'c']],
            'created' => ['create_date', ['c', 'a', 'b']],
            'created descending' => ['-create_date', ['b', 'a', 'c']],
            'priority' => ['priority', ['a', 'b', 'c']],
        ];
    }

    public function test_the_description_is_searched_but_not_sorted(): void
    {
        $this->read($this->listingWith(1), 'sort=comment')->assertStatus(400);
    }

    public function test_it_searches_the_title_and_the_description(): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, ['title' => 'Nejde internet', 'comment' => 'od včerejška']);
        $this->ticketOf($member, ['title' => 'Výměna routeru', 'comment' => 'starý nestačí']);
        $uri = '/app/v1/members/'.$member->id.'/tickets';

        $this->assertSame(['Výměna routeru'], $this->column($this->read($uri, 'filter[search]=ROUTER'), 'title'));
        $this->assertSame(['Nejde internet'], $this->column($this->read($uri, 'filter[search]=včerejška'), 'title'));
        $this->assertSame([], $this->column($this->read($uri, 'filter[search]=nikde'), 'title'));
    }

    /** A comma is part of what was typed into the search box, not a separator of terms. */
    public function test_a_comma_in_the_search_is_searched_for(): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, ['title' => 'Router, anténa']);
        $this->ticketOf($member, ['title' => 'Router']);
        $this->ticketOf($member, ['title' => 'anténa']);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets', 'filter[search]=router, ant');

        $this->assertSame(['Router, anténa'], $this->column($answer, 'title'));
    }

    /** @param  list<string>  $expected  the titles the filter leaves, by id */
    #[DataProvider('filters')]
    public function test_it_filters_by_every_filter_it_declares(string $filter, array $expected): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, [
            'title' => 'new', 'state' => TicketState::New, 'priority' => 1, 'create_date' => '2025-01-01 00:00:00',
        ]);
        $this->ticketOf($member, [
            'title' => 'planned', 'state' => TicketState::Planned, 'priority' => 2, 'create_date' => '2025-01-31 23:59:59',
        ]);
        $this->ticketOf($member, [
            'title' => 'done', 'state' => TicketState::Done, 'priority' => 3, 'create_date' => '2025-02-01 00:00:00',
        ]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets', 'sort=id&'.$filter);

        $this->assertSame($expected, $this->column($answer, 'title'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function filters(): array
    {
        return [
            'one state' => ['filter[state][is][0]=1', ['new']],
            'one of several states' => ['filter[state][is][0]=1,4', ['new', 'done']],
            'not a state' => ['filter[state][is_not][0]=4', ['new', 'planned']],
            'none of several states' => ['filter[state][is_not][0]=1,2', ['done']],
            'a priority' => ['filter[priority][is][0]=2', ['planned']],
            'one of several priorities' => ['filter[priority][is][0]=1,3', ['new', 'done']],
            'created from a day, that day included' => ['filter[create_date][gte][0]=2025-01-31', ['planned', 'done']],
            'created to a day, the whole day included' => ['filter[create_date][lte][0]=2025-01-31', ['new', 'planned']],
            'created within a range' => [
                'filter[create_date][gte][0]=2025-01-01&filter[create_date][lte][0]=2025-01-31',
                ['new', 'planned'],
            ],
            'filters together' => ['filter[state][is_not][0]=1&filter[create_date][lte][0]=2025-01-31', ['planned']],
        ];
    }

    #[DataProvider('filtersNotDeclared')]
    public function test_it_answers_400_for_a_filter_or_a_bound_it_cannot_read(string $filter): void
    {
        $this->read($this->listingWith(1), $filter)->assertStatus(400);
    }

    public function test_a_page_that_is_no_page_number_answers_400(): void
    {
        $listing = $this->listingWith(1);

        foreach (['9223372036854775807', '99999999999999999999', '0', '-1', 'abc', '1.5', '1e3'] as $page) {
            $this->read($listing, 'page='.$page)->assertStatus(400);
        }

        $this->read($listing, 'page[]=1')->assertStatus(400);
        $this->read($listing, 'page=')->assertOk()->assertJsonPath('meta.current_page', 1);
        $this->read($listing, 'page=1')->assertOk()->assertJsonCount(1, 'data');
        $this->read($listing, 'page=999999999')->assertOk()->assertJsonCount(0, 'data');
    }

    /** A filter named without a value is a filter the reader has cleared. */
    public function test_a_filter_with_no_value_filters_nothing(): void
    {
        $listing = $this->listingWith(3);

        foreach (['filter[state]=', 'filter[state][is_not][0]=', 'filter[priority]=', 'filter[create_date][gte][0]=', 'filter[create_date]='] as $cleared) {
            $this->read($listing, $cleared)->assertOk()->assertJsonCount(3, 'data');
        }
    }

    /** @return array<string, array{string}> */
    public static function filtersNotDeclared(): array
    {
        return [
            'a priority has no negation' => ['filter[priority][is_not][0]=1'],
            'a value without an operation' => ['filter[create_date]=2025-01-01'],
            'a state asked the old way' => ['filter[state_not]=4'],
            'a bound that is no date' => ['filter[create_date][gte][0]=yesterday'],
            'a bound in another format' => ['filter[create_date][lte][0]=31.1.2025'],
            'a column that is only searched' => ['filter[title][contains][0]=router'],
            'a state that is no state' => ['filter[state][is][0]=abc'],
            'a negated state that is no state' => ['filter[state][is_not][0]=abc'],
            'a state the listing does not offer' => ['filter[state][is][0]=99999999999999999999'],
            'one of the priorities is none' => ['filter[priority][is][0]=1,2,x'],
            'a state that is not a value at all' => ['filter[state][a][b]=1'],
        ];
    }

    public function test_it_describes_its_columns_and_filters(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=cs')
            ->assertJsonPath('meta.key', 'members.tickets')
            ->assertJsonPath('meta.summary', [])
            ->assertJsonPath('meta.mobile', [
                'title' => 'title', 'identifier' => 'id', 'badges' => ['state', 'priority'], 'lines' => ['type_name', 'create_date'],
            ]);

        $priorities = [
            ['value' => 1, 'label' => 'Nízká'], ['value' => 2, 'label' => 'Střední'], ['value' => 3, 'label' => 'Vysoká'],
        ];
        $columns = [];

        foreach ((array) $answer->json('meta.columns') as $column) {
            $this->assertIsArray($column);
            $columns[] = array_diff_key($column, ['options' => true]);
        }

        $this->assertSame([
            ['name' => 'id', 'label' => 'ID', 'type' => 'number', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => false],
            ['name' => 'state', 'label' => 'Stav', 'type' => 'badge', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
            ['name' => 'type_name', 'label' => 'Druh', 'type' => 'text', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
            ['name' => 'title', 'label' => 'Předmět', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            ['name' => 'comment', 'label' => 'Popis', 'type' => 'text', 'sortable' => false, 'searchable' => true, 'visible' => false, 'hideable' => true],
            ['name' => 'create_date', 'label' => 'Vytvořeno', 'type' => 'datetime', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
            ['name' => 'priority', 'label' => 'Priorita', 'type' => 'badge', 'sortable' => true, 'searchable' => false, 'visible' => true, 'hideable' => true],
        ], $columns);

        $states = $this->described($answer, 'columns', 'state')['options'];
        $this->assertIsArray($states);
        $this->assertCount(count(TicketState::cases()), $states);
        $this->assertSame(['value' => 1, 'label' => 'Nový'], $states[0]);
        $this->assertContains(['value' => 4, 'label' => 'Hotovo', 'tone' => 'success'], $states);
        $this->assertSame($priorities, $this->described($answer, 'columns', 'priority')['options']);

        $this->assertSame([
            ['name' => 'state', 'label' => 'Stav', 'type' => 'select', 'operations' => ['is', 'is_not'], 'options' => $states],
            ['name' => 'priority', 'label' => 'Priorita', 'type' => 'select', 'operations' => ['is'], 'options' => $priorities],
            ['name' => 'create_date', 'label' => 'Vytvořeno', 'type' => 'date', 'operations' => ['eq', 'neq', 'lt', 'lte', 'gt', 'gte']],
        ], $answer->json('meta.filters'));
    }

    public function test_it_labels_its_columns_and_options_in_english_too(): void
    {
        $answer = $this->read($this->listingWith(1), 'lang=en');

        $this->assertSame(
            ['ID', 'State', 'Kind', 'Subject', 'Description', 'Created', 'Priority'],
            array_column((array) $answer->json('meta.columns'), 'label'),
        );
        $this->assertSame(['State', 'Priority', 'Created'], array_column((array) $answer->json('meta.filters'), 'label'));
        $this->assertContains(
            ['value' => 3, 'label' => 'In progress', 'tone' => 'danger'],
            (array) $this->described($answer, 'filters', 'state')['options'],
        );
        $this->assertContains(['value' => 3, 'label' => 'High'], (array) $this->described($answer, 'filters', 'priority')['options']);
    }

    public function test_a_ticket_brings_its_title_its_description_and_the_moment_it_was_created(): void
    {
        $member = Member::factory()->createOne();
        $this->ticketOf($member, [
            'title' => 'Nejde internet',
            'comment' => 'Od včerejška',
            'state' => TicketState::Waiting,
            'priority' => 3,
            'create_date' => '2026-03-01 08:30:00',
        ]);

        $this->read('/app/v1/members/'.$member->id.'/tickets')
            ->assertJsonPath('data.0.title', 'Nejde internet')
            ->assertJsonPath('data.0.comment', 'Od včerejška')
            ->assertJsonPath('data.0.state', TicketState::Waiting->value)
            ->assertJsonPath('data.0.priority', 3)
            ->assertJsonPath('data.0.create_date', '2026-03-01T08:30:00+01:00');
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
        $this->ticketOf($member, ['type' => $type->id]);

        $this->read('/app/v1/members/'.$member->id.'/tickets', 'lang=cs')
            ->assertJsonPath('data.0.type', $type->id)
            ->assertJsonPath('data.0.type_name', 'Porucha');
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $member = Member::factory()->createOne();
        $type = EnumType::factory()->createOne(['value' => 'Fault']);
        $this->ticketOf($member, ['type' => $type->id, 'title' => 'Nejde internet', 'comment' => 'Od včerejška']);
        $this->ticketOf($member, ['title' => null]);

        $answer = $this->read('/app/v1/members/'.$member->id.'/tickets')->assertJsonCount(2, 'data');

        ContractSchema::assertMatches('app/memberTickets', $answer->getContent());
    }

    protected function listingWith(int $rows): string
    {
        $member = Member::factory()->createOne();

        foreach (range(1, $rows) as $index) {
            $this->ticketOf($member, ['title' => 'Tiket '.$index, 'type' => $this->translatedType('Ticket type '.$index)]);
        }

        return '/app/v1/members/'.$member->id.'/tickets';
    }

    protected function listingReader(): User
    {
        return $this->userWith('members.view', 'ticket_system.ticket.view');
    }

    protected function queryCeiling(): int
    {
        return 8;
    }

    /** A type of its own for each row, so a translation read row by row would show in the number of queries. */
    private function translatedType(string $value): int
    {
        Translation::factory()->createOne(['original_term' => $value, 'translated_term' => $value.' česky', 'lang' => 'cs']);

        return (int) EnumType::factory()->createOne(['value' => $value])->id;
    }

    /** @param  array<string, mixed>  $attributes */
    private function ticketOf(Member $member, array $attributes = []): Ticket
    {
        return Ticket::factory()->createOne([
            'member_id' => $member->id,
            'priority' => 2,
            'create_date' => '2025-06-01 12:00:00',
            ...$attributes,
        ]);
    }
}
