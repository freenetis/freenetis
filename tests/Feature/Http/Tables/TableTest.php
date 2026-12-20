<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Labels;
use App\Http\Tables\Schema\Mobile;
use App\Models\Enums\TicketState;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\AssertsTable;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * A table read through an address, the way a controller hands it out.
 */
class TableTest extends TestCase
{
    use AsksTables;
    use AssertsTable;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::TicketSystem->setting(), true);

        Route::middleware(['web', 'auth'])->prefix('app/v1')->group(function (): void {
            Route::get('test-tickets', static function (Request $request): AnonymousResourceCollection {
                $reader = $request->user();
                assert($reader instanceof User);
                $table = TicketProbeTable::for($reader);

                return $table->answer($table->rows(Ticket::query(), $request));
            })->withoutAuthorization('a throwaway listing of a test');
            Route::get('test-tickets/create', static fn (): array => [])->withoutAuthorization('a throwaway target of a test');
            Route::get('test-tickets/{ticket}', static fn (): array => [])->withoutAuthorization('a throwaway target of a test');
            Route::get('test-tickets/{ticket}/edit', static fn (): array => [])->withoutAuthorization('a throwaway target of a test');
            Route::delete('test-tickets/{ticket}', static fn (): array => [])->withoutAuthorization('a throwaway target of a test');
        });

        TicketProbeTable::$columns = static fn (): array => [
            Column::number('id')->sortable(),
            Column::badge('state')->options(TicketState::class)->sortable(),
            Column::link('title')->to('test-tickets')->sortable()->searchable(),
            Column::text('comment')->hiddenByDefault(),
        ];
        TicketProbeTable::$filters = static fn (): array => [
            Filter::select('state')->options(TicketState::class)->negatable(),
            Filter::date('create_date'),
        ];
        TicketProbeTable::$card = Mobile::card(title: 'title', identifier: 'id')->badges('state');
    }

    public function test_the_answer_carries_the_rows_and_the_whole_description(): void
    {
        $this->tickets(['a' => [], 'b' => []]);

        $answer = $this->listing('lang=cs')
            ->assertJsonPath('meta.key', 'probe.tickets')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 25)
            ->assertJsonPath('meta.per_page_options', [25, 50, 100])
            ->assertJsonPath('meta.default_sort', ['id'])
            ->assertJsonPath('meta.summary', [])
            ->assertJsonPath('meta.actions', [])
            ->assertJsonPath('meta.columns.2', [
                'name' => 'title', 'label' => 'Předmět', 'type' => 'link', 'sortable' => true, 'searchable' => true,
                'visible' => true, 'hideable' => false, 'link' => ['resource' => 'test-tickets', 'key' => 'id'],
            ])
            ->assertJsonPath('meta.columns.3.visible', false)
            ->assertJsonPath('meta.filters.1', ['name' => 'create_date', 'label' => 'Vytvořeno', 'type' => 'date', 'operations' => ['eq', 'neq', 'lt', 'lte', 'gt', 'gte']])
            ->assertJsonPath('data.0.title', 'a')
            ->assertJsonPath('data.0.actions', []);

        $this->assertTableAnswer($answer);
    }

    /** The description of every listing is one shape, which the frontend keeps a schema of. */
    public function test_the_description_has_the_shape_the_frontend_reads(): void
    {
        $this->declareActions();
        $this->tickets(['a' => []]);

        $meta = $this->listing(reader: $this->userWith('ticket_system.ticket.new', 'ticket_system.ticket.edit'))->json('meta');
        $this->assertIsArray($meta);
        $actions = $meta['actions'] ?? null;
        $this->assertIsArray($actions);
        $this->assertCount(4, $actions);

        ContractSchema::assertMatches('app/tableMeta', $meta);

        foreach ($actions as $action) {
            ContractSchema::assertMatches('app/action', $action);
        }
    }

    /** The state of a listing is whole in its address, so the links to other pages keep it. */
    public function test_the_links_to_other_pages_keep_the_sort_and_the_filters(): void
    {
        foreach (range(1, 30) as $index) {
            $this->ticket(['title' => 'router '.$index, 'state' => TicketState::New]);
        }

        $next = $this->listing('sort=-title&filter[search]=router&filter[state][is][0]=1')
            ->assertJsonPath('meta.total', 30)
            ->json('links.next');

        $this->assertIsString($next);
        parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame('-title', $query['sort']);
        $this->assertSame(['search' => 'router', 'state' => ['is' => ['1']]], $query['filter']);
        $this->assertSame('2', $query['page']);
    }

    public function test_the_visible_columns_of_the_address_must_be_declared(): void
    {
        $this->listing('columns=id,title')->assertOk();
        $this->listing('columns=')->assertOk();
        $this->listing('columns=id,price')->assertStatus(400);
    }

    public function test_the_page_size_is_one_of_those_the_table_offers(): void
    {
        $this->listing('per_page=50')->assertOk()->assertJsonPath('meta.per_page', 50);
        $this->listing('per_page=10')->assertStatus(400);
        $this->listing('per_page=0')->assertStatus(400);
        $this->listing('per_page=')->assertStatus(400);
    }

    /** The check every listing test runs sees an action whose address the backend serves, and one it does not. */
    public function test_the_generic_check_follows_every_action_to_a_route(): void
    {
        $this->declareActions();
        $this->tickets(['a' => []]);
        $reader = $this->userWith('ticket_system.ticket.new', 'ticket_system.ticket.edit');

        $answer = $this->listing('lang=cs', $reader)
            ->assertJsonPath('data.0.actions', ['show', 'edit', 'delete'])
            ->assertJsonPath('meta.actions.0.label', 'Přidat');

        $this->assertSame(['create', 'show', 'edit', 'delete'], array_column((array) $answer->json('meta.actions'), 'name'));
        $this->assertTableAnswer($answer);
    }

    public function test_the_generic_check_fails_on_an_action_that_leads_nowhere(): void
    {
        foreach ([
            ['name' => 'edit', 'kind' => 'form', 'uri' => 'test-tickets/{id}/rename'],
            ['name' => 'drop', 'kind' => 'request', 'method' => 'PUT', 'uri' => 'test-tickets/{id}'],
            ['name' => 'export', 'kind' => 'download', 'uri' => 'test-exports'],
            ['name' => 'show', 'kind' => 'navigate', 'to' => ['resource' => 'test-nothing', 'id' => '{id}']],
            ['name' => 'odd', 'kind' => 'teleport', 'uri' => 'test-tickets'],
        ] as $action) {
            try {
                $this->assertActionLeadsSomewhere($action);
            } catch (AssertionFailedError) {
                continue;
            }

            $this->fail("The action `{$action['name']}` leads nowhere and the check let it be.");
        }

        $this->assertActionLeadsSomewhere(['name' => 'edit', 'kind' => 'form', 'uri' => 'test-tickets/{id}/edit?from=list']);
        $this->assertActionLeadsSomewhere(['name' => 'drop', 'kind' => 'request', 'method' => 'DELETE', 'uri' => 'test-tickets/{id}']);
        $this->assertActionLeadsSomewhere(['name' => 'show', 'kind' => 'navigate', 'to' => ['resource' => 'test-tickets', 'id' => '{id}']]);
        $this->assertActionLeadsSomewhere(['name' => 'list', 'kind' => 'navigate', 'to' => ['resource' => 'test-tickets', 'query' => []]]);
    }

    /** A column nobody translated shows as its key, which is what the generic check is there to catch. */
    public function test_the_generic_check_fails_on_a_label_that_is_still_a_key(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('phone')];
        $this->tickets(['a' => []]);
        $answer = $this->listing();

        $this->assertSame('tables.fields.phone', $answer->json('meta.columns.1.label'));

        try {
            $this->assertTableAnswer($answer);
        } catch (AssertionFailedError $failure) {
            $this->assertStringContainsString('labelled with its translation key', $failure->getMessage());

            return;
        }

        $this->fail('A label that is a translation key passed the check.');
    }

    /** An agenda's own text wins over the one every agenda shares. */
    public function test_a_label_comes_from_the_agenda_or_from_the_shared_file(): void
    {
        app()->setLocale('cs');

        $this->assertSame('Předmět', Labels::of('tickets', 'fields', 'title'));
        $this->assertSame('Upravit', Labels::of('tickets', 'actions', 'edit'));

        Lang::addLines(['tickets.actions.edit' => 'Upravit tiket'], 'cs');

        $this->assertSame('Upravit tiket', Labels::of('tickets', 'actions', 'edit'));

        app()->setLocale('en');

        $this->assertSame('Subject', Labels::of('tickets', 'fields', 'title'));
        $this->assertSame('Delete this record permanently? This cannot be undone.', Labels::of('tickets', 'confirm', 'delete'));
    }

    private function declareActions(): void
    {
        TicketProbeTable::$actions = static fn (): array => [
            Action::create('test-tickets/create')->can('create', Ticket::class),
            Action::show('test-tickets')->can('update'),
            Action::edit('test-tickets')->can('update'),
            Action::delete('test-tickets', archived: false)->can('update'),
        ];
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(string $query = '', ?User $reader = null): TestResponse
    {
        return $this->actingAs($reader ?? $this->userWith())
            ->getJson('/app/v1/test-tickets'.($query === '' ? '' : '?'.$query));
    }
}
