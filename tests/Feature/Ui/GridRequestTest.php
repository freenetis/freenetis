<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Support\StringKeys;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\Filter\Condition;
use App\Ui\Grid\Filter\Filter;
use App\Ui\Grid\Filter\FilterOperator;
use App\Ui\Grid\Filter\ParsedFilter;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridRequest;
use App\Ui\Grid\GridState;
use App\Ui\Grid\Payload\GridLinks;
use App\Ui\Grid\SortDirection;
use Tests\TestCase;

/**
 * Stav gridu z parametrů dotazu (kapitola 5.2).
 *
 * Stará verze držela stav v segmentech cesty, takže jedna stránka unesla
 * jediný stránkovatelný grid. Testy drží to, co se tím mění.
 */
class GridRequestTest extends TestCase
{
    private function grid(string $id = 'users-show-all-grid'): GridDefinition
    {
        $grid = GridDefinition::for($id, 'users/show_all');
        $grid->column('id')->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('surname')->orderable()->filterable();
        $grid->column('login');

        return $grid;
    }

    /**
     * Stav gridu je celý v odkazu.
     *
     * Co v něm chybí, zmizí kliknutím na hlavičku sloupce nebo na další
     * stránku — a filtr s vybranými sloupci v něm chyběly.
     */
    public function test_a_link_of_the_grid_carries_its_filter_and_columns_back(): void
    {
        $state = new GridState(
            filter: new ParsedFilter(new Filter([new Condition('surname', FilterOperator::Contains, 'novák')])),
            columns: ['id', 'surname'],
        );

        $url = (new GridLinks('users-show-all-grid', 'users/show_all'))->sortBy($state, 'surname');

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $read = GridRequest::stateFor($this->grid(), StringKeys::of($query));

        $this->assertSame(['id', 'surname'], $read->columns);
        $this->assertSame([], $read->filter->rejected);
        $this->assertSame('surname', $read->filter->filter->conditions[0]->field);
        $this->assertSame('novák', $read->filter->filter->conditions[0]->value);
    }

    public function test_two_grids_on_one_page_keep_their_own_page_and_sorting(): void
    {
        $query = [
            'g' => [
                'users-show-all-grid' => ['page' => 3, 'sort' => 'surname', 'dir' => 'desc'],
                'devices-grid' => ['page' => 7],
            ],
        ];

        $users = GridRequest::stateFor($this->grid(), $query);
        $devices = GridRequest::stateFor($this->grid('devices-grid'), $query);

        $this->assertSame(3, $users->page);
        $this->assertSame('surname', $users->sort[0]->column);
        $this->assertSame(SortDirection::Desc, $users->sort[0]->direction);

        $this->assertSame(7, $devices->page);
        $this->assertSame([], $devices->sort);
    }

    /** Sdílené odkazy a tlačítko zpět mají dál fungovat. */
    public function test_an_unnamed_page_belongs_to_the_primary_grid_only(): void
    {
        $query = ['page' => 4, 'per_page' => 25];

        $this->assertSame(4, GridRequest::stateFor($this->grid(), $query, primary: true)->page);
        $this->assertSame(25, GridRequest::stateFor($this->grid(), $query, primary: true)->perPage);
        $this->assertSame(1, GridRequest::stateFor($this->grid(), $query)->page);
    }

    public function test_a_page_size_from_the_url_cannot_pull_the_whole_table(): void
    {
        $state = GridRequest::stateFor($this->grid(), [
            'g' => ['users-show-all-grid' => ['per_page' => 1000000]],
        ]);

        $this->assertSame(GridRequest::MAX_PER_PAGE, $state->perPage);
    }

    public function test_sorting_by_a_column_the_grid_does_not_offer_is_ignored(): void
    {
        $byHidden = GridRequest::stateFor($this->grid(), [
            'g' => ['users-show-all-grid' => ['sort' => 'login']],
        ]);

        $byUnknown = GridRequest::stateFor($this->grid(), [
            'g' => ['users-show-all-grid' => ['sort' => 'password']],
        ]);

        $this->assertSame([], $byHidden->sort);
        $this->assertSame([], $byUnknown->sort);
    }

    public function test_a_filter_arrives_as_json_and_is_measured_against_the_declaration(): void
    {
        $state = GridRequest::stateFor($this->grid(), [
            'g' => ['users-show-all-grid' => ['filter' => json_encode([
                'match' => 'any',
                'conditions' => [
                    ['field' => 'id', 'op' => 'gt', 'value' => 10],
                    ['field' => 'login', 'op' => 'eq', 'value' => 'x'],
                ],
            ])]],
        ]);

        $this->assertCount(1, $state->filter->filter->conditions);
        $this->assertSame('any', $state->filter->filter->match->value);
        $this->assertFalse($state->filter->isComplete());
    }

    public function test_the_chosen_columns_are_narrowed_to_the_ones_the_grid_declares(): void
    {
        $state = GridRequest::stateFor($this->grid(), [
            'g' => ['users-show-all-grid' => ['columns' => 'id,password,login']],
        ]);

        $this->assertSame(['id', 'login'], $state->columns);
    }

    public function test_without_a_choice_the_grid_keeps_its_own_default_visibility(): void
    {
        $this->assertNull(GridRequest::stateFor($this->grid(), [])->columns);
    }
}
