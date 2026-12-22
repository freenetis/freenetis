<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Icon;
use App\Models\Affiliation;
use App\Models\IpAddress;
use App\Models\Message;
use App\Models\Ticket;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Feature\Http\Tables\Fixtures\AddressProbeTable;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * An action says what it is, where it leads and what follows, and stands
 * on a Policy method that decides who is offered it.
 */
class ActionTest extends TestCase
{
    use AsksTables;
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([Module::TicketSystem, Module::Networks, Module::Notification, Module::Redirection] as $module) {
            app(Settings::class)->set($module->setting(), true);
        }
    }

    public function test_an_action_that_goes_to_a_record_names_the_resource_and_the_id(): void
    {
        $this->assertSame(
            [
                'name' => 'open', 'label' => 'Otevřít', 'scope' => 'row', 'kind' => 'navigate',
                'to' => ['resource' => 'tickets', 'id' => '{id}'], 'target' => 'page', 'after' => 'none',
            ],
            Action::make('open')->navigate('tickets')->toMeta('Otevřít', null),
        );
        $this->assertSame(
            ['resource' => 'members', 'id' => '{member_id}'],
            Action::make('member')->navigate('members', '{member_id}')->toMeta('Člen', null)['to'],
        );
    }

    public function test_an_action_that_goes_to_another_listing_carries_its_filter(): void
    {
        $meta = Action::make('devices')->navigate('devices', query: ['filter[user_id]' => '{id}'])->toMeta('Zařízení', null);

        $this->assertSame(['resource' => 'devices', 'query' => ['filter[user_id]' => '{id}']], $meta['to']);
        $this->assertArrayNotHasKey('uri', $meta);
    }

    public function test_an_action_that_opens_a_form_names_its_address(): void
    {
        $meta = Action::make('send_sms')->icon(Icon::Sms)->form('sms-messages/create?contact={id}')
            ->target('dialog')->after('reload')->toMeta('Poslat SMS', null);

        $this->assertSame([
            'name' => 'send_sms', 'label' => 'Poslat SMS', 'icon' => 'sms', 'scope' => 'row', 'kind' => 'form',
            'uri' => 'sms-messages/create?contact={id}', 'target' => 'dialog', 'after' => 'reload',
        ], $meta);
    }

    public function test_an_action_that_sends_a_request_names_the_method_and_asks_first(): void
    {
        $meta = Action::make('cancel_redirection')->icon(Icon::Cancel)
            ->request('DELETE', 'ip-addresses/{id}/redirection')->confirm()->tone('danger')
            ->toMeta('Zrušit přesměrování', 'Opravdu zrušit?');

        $this->assertSame([
            'name' => 'cancel_redirection', 'label' => 'Zrušit přesměrování', 'icon' => 'cancel', 'scope' => 'row',
            'kind' => 'request', 'uri' => 'ip-addresses/{id}/redirection', 'method' => 'DELETE',
            'target' => 'page', 'after' => 'none', 'confirm' => 'Opravdu zrušit?', 'tone' => 'danger',
        ], $meta);
    }

    public function test_an_action_that_downloads_names_its_address(): void
    {
        $meta = Action::make('export')->icon(Icon::Download)->scope(Action::SCOPE_TABLE)
            ->download('members/export')->target('new_tab')->toMeta('Export', null);

        $this->assertSame([
            'name' => 'export', 'label' => 'Export', 'icon' => 'download', 'scope' => 'table', 'kind' => 'download',
            'uri' => 'members/export', 'target' => 'new_tab', 'after' => 'none',
        ], $meta);
    }

    /** The question is sent only by an action that asks, whatever text the table has for it. */
    public function test_an_action_that_does_not_ask_carries_no_question(): void
    {
        $action = Action::make('open')->navigate('tickets');

        $this->assertFalse($action->asksConfirmation());
        $this->assertArrayNotHasKey('confirm', $action->toMeta('Otevřít', 'Opravdu?'));
        $this->assertTrue(Action::make('drop')->request('DELETE', 'tickets/{id}')->confirm()->asksConfirmation());
    }

    public function test_the_standard_actions_come_ready(): void
    {
        $this->assertSame([
            'name' => 'create', 'label' => 'L', 'icon' => 'add', 'scope' => 'table', 'kind' => 'form',
            'uri' => 'tickets/create?member=5', 'target' => 'dialog', 'after' => 'reload', 'tone' => 'primary',
        ], Action::create('tickets/create?member=5')->toMeta('L', null));

        $this->assertSame([
            'name' => 'show', 'label' => 'L', 'icon' => 'show', 'scope' => 'row', 'kind' => 'navigate',
            'to' => ['resource' => 'tickets', 'id' => '{id}'], 'target' => 'page', 'after' => 'none',
        ], Action::show('tickets')->toMeta('L', null));

        $this->assertSame([
            'name' => 'edit', 'label' => 'L', 'icon' => 'edit', 'scope' => 'row', 'kind' => 'form',
            'uri' => 'tickets/{id}/edit', 'target' => 'dialog', 'after' => 'reload',
        ], Action::edit('tickets')->toMeta('L', null));

        $this->assertSame([
            'name' => 'archive', 'label' => 'L', 'icon' => 'archive', 'scope' => 'row', 'kind' => 'form',
            'uri' => 'tickets/{id}/archival/create', 'target' => 'dialog', 'after' => 'reload',
        ], Action::archive('tickets')->toMeta('L', null));

        $this->assertSame([
            'name' => 'delete', 'label' => 'L', 'icon' => 'delete', 'scope' => 'row', 'kind' => 'request',
            'uri' => 'tickets/{id}/permanently', 'method' => 'DELETE', 'target' => 'page', 'after' => 'reload',
            'confirm' => 'Q', 'tone' => 'danger',
        ], Action::delete('tickets')->toMeta('L', 'Q'));

        $this->assertSame(
            'contacts/{id}',
            Action::delete('contacts', archived: false)->toMeta('L', 'Q')['uri'],
            'A model without an archive is deleted at once.',
        );

        $this->assertSame([
            'name' => 'restore', 'label' => 'L', 'icon' => 'restore', 'scope' => 'row', 'kind' => 'request',
            'uri' => 'tickets/{id}/restoration', 'method' => 'PUT', 'target' => 'page', 'after' => 'reload',
            'confirm' => 'Q',
        ], Action::restore('tickets')->toMeta('L', 'Q'));
    }

    public function test_an_action_is_of_a_row_unless_it_says_otherwise(): void
    {
        $this->assertTrue(Action::make('open')->isFor(Action::SCOPE_ROW));
        $this->assertTrue(Action::create('tickets/create')->isFor(Action::SCOPE_TABLE));
        $this->assertFalse(Action::create('tickets/create')->isFor(Action::SCOPE_ROW));
        $this->assertTrue(Action::make('edit')->scope(Action::SCOPE_RECORD)->isFor(Action::SCOPE_RECORD));
    }

    /** An action nobody put on a Policy method would be offered to everybody, so it is refused outright. */
    public function test_an_action_that_stands_on_no_policy_method_throws(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Action edit stands on no Policy method.');

        Action::edit('tickets')->allows($this->userWith('ticket_system.ticket.edit'), $this->ticket());
    }

    public function test_an_action_that_does_not_say_what_it_does_throws(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Action send does not say what it does.');

        Action::make('send')->can('update')->toMeta('Poslat', null);
    }

    public function test_a_row_action_asks_the_policy_of_the_row(): void
    {
        $action = Action::edit('tickets')->can('update');
        $ticket = $this->ticket();

        $this->assertTrue($action->allows($this->userWith('ticket_system.ticket.edit'), $ticket));
        $this->assertFalse($action->allows($this->userWith('ticket_system.ticket.view'), $ticket));
    }

    /** A module that is off takes the action away like a missing right does. */
    public function test_a_refusal_of_any_kind_takes_the_action_away(): void
    {
        $action = Action::edit('tickets')->can('update');
        $editor = $this->userWith('ticket_system.ticket.edit');
        $ticket = $this->ticket();

        app(Settings::class)->set(Module::TicketSystem->setting(), false);

        $this->assertFalse($action->allows($editor, $ticket));
    }

    public function test_an_action_of_the_listing_names_what_it_asks_about(): void
    {
        $action = Action::create('tickets/create')->can('create', Ticket::class);

        $this->assertTrue($action->allows($this->userWith('ticket_system.ticket.new')));
        $this->assertFalse($action->allows($this->userWith('ticket_system.ticket.edit')));
    }

    /** With neither a row nor a subject there is nothing to ask a Policy about. */
    public function test_an_action_with_nothing_to_ask_about_is_refused(): void
    {
        $this->assertFalse(Action::edit('tickets')->can('update')->allows($this->userWith('ticket_system.ticket.edit')));
    }

    public function test_a_subject_named_by_the_action_wins_over_the_row(): void
    {
        $member = $this->member();
        $action = Action::make('edit_member')->form('members/{member_id}/edit')->can('update', $member);

        $this->assertTrue($action->allows($this->userWith('members.edit', 'members.name.edit'), $this->ticket()));
        $this->assertFalse($action->allows($this->userWith('ticket_system.ticket.edit'), $this->ticket()));
    }

    /** An action about another record asks the Policy of that record, which the listing loads with its rows. */
    public function test_an_action_on_a_relation_asks_the_related_record_the_row_loaded(): void
    {
        $action = Action::make('edit_member')->form('members/{member_id}/edit')->can('update')->on('member');
        $editor = $this->userWith('members.edit', 'members.name.edit');
        $ticket = $this->ticket(['member_id' => $this->member()->id]);
        $ofFormer = $this->ticket(['member_id' => $this->member(['type' => Affiliation::FORMER])->id]);

        $this->assertTrue($action->allows($editor, $ticket->load('member')));
        $this->assertFalse($action->allows($editor, $ofFormer->load('member')), 'The state of the related record did not decide.');
        $this->assertFalse($action->allows($this->userWith('ticket_system.ticket.edit'), $ticket));
    }

    /** A row must never start a query, so a relation nobody loaded is a refusal and not a lazy load. */
    public function test_an_action_on_a_relation_that_is_not_loaded_is_refused_without_a_query(): void
    {
        $action = Action::make('edit_member')->form('members/{member_id}/edit')->can('update')->on('member');
        $editor = $this->userWith('members.edit', 'members.name.edit');
        $ticket = $this->ticket(['member_id' => $this->member()->id]);
        $nobodys = $this->ticket(['member_id' => null])->load('member');
        $editor->can('update', $this->member());

        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $this->assertFalse($action->allows($editor, $ticket));
        $this->assertFalse($action->allows($editor, $nobodys), 'A row with no related record has nothing to act on.');
        $this->assertSame(0, $queries);
        $this->assertFalse($ticket->relationLoaded('member'));
    }

    /** A row action nobody on the page is offered is not described, so the frontend draws no empty column. */
    public function test_a_row_action_is_described_only_when_a_row_of_the_page_lists_it(): void
    {
        AddressProbeTable::$actions = static fn (): array => [
            Action::make('cancel_redirection')->icon(Icon::Cancel)
                ->request('DELETE', 'ip-addresses/{id}/redirection')->confirm()->can('cancelRedirection'),
        ];
        $plain = $this->address('10.0.0.1');
        $redirected = $this->address('10.0.0.2');
        $reader = $this->userWith('redirect.delete');
        $table = AddressProbeTable::for($reader);
        $this->actingAs($reader);

        $none = $this->answerOf($table, 2);
        $this->assertSame([[], []], array_column($none['data'], 'actions'));
        $this->assertSame([], $none['meta']['actions']);

        DB::table('messages_ip_addresses')->insert([
            'message_id' => Message::factory()->createOne()->id,
            'ip_address_id' => $redirected->id,
            'datetime' => now(),
        ]);

        $some = $this->answerOf($table, 2);
        $this->assertSame([$plain->id => [], $redirected->id => ['cancel_redirection']], array_column($some['data'], 'actions', 'id'));
        $this->assertSame(['cancel_redirection'], array_column($some['meta']['actions'], 'name'));
    }

    public function test_an_action_the_reader_has_no_right_to_appears_nowhere(): void
    {
        TicketProbeTable::$actions = static fn (): array => [
            Action::create('tickets/create')->can('create', Ticket::class),
            Action::edit('tickets')->can('update'),
        ];
        $this->ticket();
        $reader = $this->userWith('ticket_system.ticket.view');
        $this->actingAs($reader);

        $table = TicketProbeTable::for($reader);
        $answer = $this->ticketsOf($table);

        $this->assertSame([[]], array_column($answer['data'], 'actions'));
        $this->assertSame([], $answer['meta']['actions']);
    }

    /** An action of the listing does not depend on its rows, so an empty listing still offers it. */
    public function test_an_action_of_the_listing_is_described_whatever_the_rows(): void
    {
        TicketProbeTable::$actions = static fn (): array => [
            Action::create('tickets/create')->can('create', Ticket::class),
            Action::edit('tickets')->can('update'),
            Action::delete('tickets', archived: false)->can('update'),
        ];
        $reader = $this->userWith('ticket_system.ticket.new', 'ticket_system.ticket.edit');
        $this->actingAs($reader);
        $table = TicketProbeTable::for($reader);

        $empty = $this->in('cs', fn (): array => $this->ticketsOf($table));
        $this->assertSame(['create'], array_column($empty['meta']['actions'], 'name'));
        $this->assertSame('Přidat', $empty['meta']['actions'][0]['label']);

        $this->ticket();

        $full = $this->in('cs', fn (): array => $this->ticketsOf($table));
        $this->assertSame(['create', 'edit', 'delete'], array_column($full['meta']['actions'], 'name'), 'The order is the order of declaration.');
        $this->assertSame([['edit', 'delete']], array_column($full['data'], 'actions'));
        $this->assertSame('Chcete tento záznam smazat trvale? Smazání nejde vrátit.', $full['meta']['actions'][2]['confirm']);
        $this->assertArrayNotHasKey('confirm', $full['meta']['actions'][1]);
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{actions: list<array<string, mixed>>}}
     */
    private function ticketsOf(TicketProbeTable $table): array
    {
        /** @var array{data: list<array<string, mixed>>, meta: array{actions: list<array<string, mixed>>}} $answer */
        $answer = $table->answer($table->rows(Ticket::query(), Request::create('/app/v1/probe')))->response()->getData(true);

        return $answer;
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{actions: list<array<string, mixed>>}}
     */
    private function answerOf(AddressProbeTable $table, int $rows): array
    {
        $page = $table->rows(IpAddress::query()->with('messages'), Request::create('/app/v1/probe'));
        $this->assertCount($rows, $page->items());

        /** @var array{data: list<array<string, mixed>>, meta: array{actions: list<array<string, mixed>>}} $answer */
        $answer = $table->answer($page)->response()->getData(true);

        return $answer;
    }
}
