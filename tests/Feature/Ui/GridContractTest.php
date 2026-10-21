<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Ui\Callbacks\CallbackName;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\Filter\Filter;
use App\Ui\Grid\Filter\FilterParser;
use App\Ui\Grid\Filter\ParsedFilter;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridState;
use App\Ui\Grid\MobileLayout;
use App\Ui\Grid\RowAction;
use App\Ui\Grid\Rows\BackendCallbacks;
use App\Ui\Grid\SortDirection;
use App\Ui\Grid\Sorting;
use RuntimeException;
use Tests\Support\ContractSchema;
use Tests\Support\GridPayloadReader;
use Tests\TestCase;

/**
 * Grid jako metadata (kapitola 5.2).
 *
 * Tvar se měří proti zmrazenému schématu, ne proti tomu, co se zrovna
 * napsalo — jinak by se kontrakt posouval s každou úpravou.
 */
class GridContractTest extends TestCase
{
    private function grid(): GridDefinition
    {
        $grid = GridDefinition::for('users-show-all-grid', 'users/show_all');

        $grid->column('id', 'ID')->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('surname', 'Příjmení')->orderable()->filterable()->searchable();
        $grid->column('login', 'Login');

        $grid->actions('Akce')
            ->add((new RowAction('id', 'Ukaž uživatele', 'users/show'))->icon('member'));

        $grid->button('export/vcard/users', 'Exportovat kontakty');

        return $grid;
    }

    /** @param array<string, mixed> $row */
    private function read(GridDefinition $grid, array ...$row): GridPayloadReader
    {
        return GridPayloadReader::of($grid->rows($row)->toUiArray());
    }

    public function test_the_payload_has_the_shape_the_frontend_has_frozen(): void
    {
        $payload = $this->grid()
            ->rows([['id' => 101, 'surname' => 'Testovic', 'login' => 'test']])
            ->toUiArray();

        ContractSchema::assertMatches('grid', json_encode($payload));
    }

    /**
     * Stará verze serializuje celý řádek ORM, a proto `users/show_all`
     * dodnes posílá hash hesla i aplikační heslo v otevřeném tvaru.
     */
    public function test_a_column_nobody_declared_cannot_reach_the_answer(): void
    {
        $grid = $this->grid()->rows([[
            'id' => 101,
            'surname' => 'Testovic',
            'login' => 'test',
            'password' => '$2y$12$hash',
            'application_password' => 'otevřeným textem',
        ]]);

        $payload = $grid->toUiArray();

        $this->assertSame(
            ['id', 'surname', 'login', 'actions'],
            array_keys(GridPayloadReader::of($payload)->row(0)),
        );
        $this->assertStringNotContainsString('otevřeným textem', (string) json_encode($payload));
    }

    public function test_the_sort_link_is_relative_named_after_the_grid_and_flips_the_sorted_column(): void
    {
        $grid = $this->grid()->state(new GridState(sort: [new Sorting('surname', SortDirection::Asc)]));
        $fields = GridPayloadReader::of($grid->toUiArray())->fields();

        $this->assertSame('asc', $fields['surname']['direction']);

        $sorted = urldecode(GridPayloadReader::stringIn($fields['surname'], 'return_link'));
        $unsorted = urldecode(GridPayloadReader::stringIn($fields['id'], 'return_link'));

        $this->assertStringStartsWith('users/show_all?', $sorted);
        $this->assertStringContainsString('g[users-show-all-grid][dir]=desc', $sorted);
        $this->assertStringContainsString('g[users-show-all-grid][dir]=asc', $unsorted);
        $this->assertNull($fields['id']['direction']);
    }

    public function test_a_column_that_cannot_be_ordered_offers_no_link(): void
    {
        $fields = GridPayloadReader::of($this->grid()->toUiArray())->fields();

        $this->assertFalse($fields['login']['order']);
        $this->assertNull($fields['login']['return_link']);
    }

    public function test_the_action_column_keeps_its_name_while_its_label_changes_with_the_language(): void
    {
        $reader = $this->read($this->grid(), ['id' => 101, 'surname' => 'Testovic', 'login' => 'test']);

        $actions = $reader->row(0)['actions'];
        $this->assertIsArray($actions);
        $this->assertIsArray($actions[0]);
        $this->assertSame('users/show/101', $actions[0]['url']);

        $this->assertSame('Akce', $reader->fields()['actions']['label']);
    }

    public function test_a_record_without_the_value_an_action_needs_does_not_offer_that_action(): void
    {
        $reader = $this->read($this->grid(), ['surname' => 'Testovic', 'login' => 'test']);

        $this->assertSame([], $reader->row(0)['actions']);
    }

    public function test_a_hidden_column_is_not_sent_and_the_reader_can_choose_otherwise(): void
    {
        $grid = $this->grid();
        $grid->column('comment', 'Poznámka')->hiddenByDefault();

        $this->assertNotContains('comment', GridPayloadReader::of($grid->toUiArray())->fieldNames());

        // Pořadí určuje deklarace, ne výběr: přetahování sloupců je až
        // „později" (kapitola 5.2.5), takže výběr sloupec jen zapíná.
        $chosen = $grid->state(new GridState(columns: ['id', 'comment']))->toUiArray();
        $this->assertSame(['id', 'actions', 'comment'], GridPayloadReader::of($chosen)->fieldNames());
    }

    public function test_the_mobile_card_says_which_columns_carry_the_record(): void
    {
        $layout = (new MobileLayout)
            ->title('surname')
            ->badges(['login', ['column' => 'id', 'label' => 'č.']]);

        $this->assertSame([
            'title' => ['column' => 'surname'],
            'badges' => [['column' => 'login'], ['column' => 'id', 'label' => 'č.']],
        ], $this->grid()->mobileLayout($layout)->toUiArray()['mobile_layout']);
    }

    public function test_a_cell_the_server_has_to_draw_arrives_drawn(): void
    {
        app(BackendCallbacks::class)->register(
            CallbackName::MemberTypeField,
            static fn (mixed $value): string => 'řádný člen',
        );

        $grid = GridDefinition::for('members-grid', 'members/show_all');
        $grid->column('type')->callback(CallbackName::MemberTypeField);

        $reader = $this->read($grid, ['type' => 1]);

        $this->assertTrue($reader->fields()['type']['applied_callback']);
        $this->assertSame('řádný člen', $reader->row(0)['type']);
    }

    public function test_a_cell_the_server_has_to_draw_and_cannot_is_an_error_not_a_raw_value(): void
    {
        $grid = GridDefinition::for('members-grid', 'members/show_all');
        $grid->column('type')->callback(CallbackName::FeesNameField);

        $this->expectException(RuntimeException::class);

        $grid->rows([['type' => 1]])->toUiArray();
    }

    public function test_a_callback_the_frontend_draws_travels_as_a_name(): void
    {
        $grid = GridDefinition::for('members-grid', 'members/show_all');
        $grid->column('balance')->callback(CallbackName::Money, 'CZK');

        $reader = $this->read($grid, ['balance' => '12.50']);

        $this->assertSame('money', $reader->fields()['balance']['callback']);
        $this->assertFalse($reader->fields()['balance']['applied_callback']);
        $this->assertSame('12.50', $reader->row(0)['balance']);
    }

    public function test_search_falls_back_to_the_text_columns_the_grid_shows(): void
    {
        $this->assertSame(['surname'], $this->grid()->toUiArray()['searchable']);

        $plain = GridDefinition::for('towns-grid', 'towns/show_all');
        $plain->column('name');
        $plain->column('zip_code');

        $this->assertSame(['name', 'zip_code'], $plain->toUiArray()['searchable']);
    }

    public function test_a_saved_view_that_names_something_the_grid_refuses_loads_incomplete(): void
    {
        $grid = $this->grid();

        $parsed = FilterParser::parse([
            'match' => 'all',
            'conditions' => [
                ['field' => 'id', 'op' => 'gt', 'value' => 10],
                ['field' => 'login', 'op' => 'eq', 'value' => 'test'],
                ['field' => 'surname', 'op' => 'bit_set', 'value' => 2],
                ['field' => 'nothing', 'op' => 'eq', 'value' => 1],
            ],
        ], $grid->columns());

        $reader = GridPayloadReader::of($grid->state(new GridState(filter: $parsed))->toUiArray());

        $this->assertFalse($parsed->isComplete());
        $this->assertCount(1, $parsed->filter->conditions);
        $this->assertSame([
            'sloupec `login` se filtrovat nedá',
            'operátor `bit_set` není pro typ `text`',
            'takový sloupec grid neposílá',
        ], array_column($reader->listAt('incomplete_filter'), 'reason'));
    }

    public function test_an_empty_filter_is_still_a_filter_and_not_a_missing_key(): void
    {
        $payload = $this->grid()->toUiArray();

        $this->assertSame(['match' => 'all', 'conditions' => []], $payload['filter']);
        $this->assertSame([], $payload['incomplete_filter']);
        $this->assertTrue((new ParsedFilter(new Filter))->isComplete());
    }
}
