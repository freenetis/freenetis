<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Domain\Network\Queries\VlansOverview;
use App\Models\Device;
use App\Models\Iface;
use App\Models\IfacesVlan;
use App\Models\User;
use App\Models\Vlan;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\Filter\Condition;
use App\Ui\Grid\Filter\Filter;
use App\Ui\Grid\Filter\FilterMatch;
use App\Ui\Grid\Filter\FilterOperator;
use App\Ui\Grid\Filter\ParsedFilter;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridState;
use App\Ui\Grid\Query\GridQuery;
use App\Ui\Grid\SortDirection;
use App\Ui\Grid\Sorting;
use App\Ui\Grid\Summary;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PayloadReader;
use Tests\TestCase;

/**
 * Dotaz, který grid složí z deklarace a stavu.
 *
 * Běží proti PostgreSQL, protože zrovna tady se na SQLite nepozná nic
 * z toho, co nás pálí: `ILIKE`, kolace při řazení ani chování `COUNT`.
 */
class GridQueryTest extends TestCase
{
    use RefreshDatabase;

    private function grid(): GridDefinition
    {
        $grid = GridDefinition::for('users-show-all-grid', 'users/show_all');
        $grid->column('id')->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('surname')->orderable()->filterable()->searchable();
        $grid->column('login')->searchable();

        return $grid;
    }

    private function users(string ...$surnames): void
    {
        foreach ($surnames as $index => $surname) {
            User::factory()->create(['surname' => $surname, 'login' => 'u'.$index]);
        }
    }

    private function load(GridState $state, bool $countExactly = true): PayloadReader
    {
        return PayloadReader::of(
            GridQuery::load($this->grid(), User::query(), $state, $countExactly)->toUiArray(),
        );
    }

    public function test_a_page_carries_only_its_own_rows_and_says_how_many_there_are(): void
    {
        $this->users('Adamec', 'Bartoš', 'Cejp', 'Dvořák', 'Erben');

        $reader = $this->load(new GridState(page: 2, perPage: 2, sort: [new Sorting('surname')]));

        $this->assertCount(2, $reader->rows());
        $this->assertSame('Cejp', $reader->row(0)['surname']);
        $this->assertSame(5, $reader->integerIn('paginator', 'total_items'));
        $this->assertSame(3, $reader->integerIn('paginator', 'total_pages'));
        $this->assertTrue($reader->mapAt('paginator')['total_known']);
    }

    /**
     * `logs` má 130 tisíc řádků, `transfers` 570 tisíc a `email_queues`
     * 3,7 milionu — přesný `COUNT` je tam drahý, takže grid umí režim
     * „jen předchozí a další" (kapitola 5.2.5).
     */
    public function test_a_table_too_big_to_count_still_knows_whether_there_is_a_next_page(): void
    {
        $this->users('Adamec', 'Bartoš', 'Cejp');

        $reader = $this->load(new GridState(perPage: 2), countExactly: false);

        $this->assertFalse($reader->mapAt('paginator')['total_known']);
        $this->assertSame(2, $reader->mapAt('paginator')['next_page']);
        $this->assertFalse($reader->mapAt('paginator')['last_page']);
        $this->assertCount(2, $reader->rows());
    }

    public function test_without_an_exact_count_the_last_page_offers_no_next_one(): void
    {
        $this->users('Adamec', 'Bartoš', 'Cejp');

        $reader = $this->load(new GridState(page: 2, perPage: 2), countExactly: false);

        $this->assertFalse($reader->mapAt('paginator')['total_known']);
        $this->assertFalse($reader->mapAt('paginator')['next_page']);
        $this->assertCount(1, $reader->rows());
    }

    /**
     * Filtr nad dotazem, který spojuje tabulky.
     *
     * `id` i `name` mají `vlans`, `ifaces` i `devices`, takže bez tabulky
     * před jménem Postgres odpoví „column reference is ambiguous“ a z výpisu
     * se stane chyba serveru.
     */
    public function test_a_filter_over_a_joined_query_says_which_table_it_means(): void
    {
        $wanted = Vlan::factory()->createOne(['name' => 'Správa', 'tag_802_1q' => 20]);
        Vlan::factory()->createOne(['name' => 'Klienti', 'tag_802_1q' => 10]);

        $iface = Iface::factory()->createOne(['device_id' => Device::factory()->createOne(['name' => 'AP'])->id]);
        IfacesVlan::factory()->createOne(['iface_id' => $iface->id, 'vlan_id' => $wanted->id]);

        $grid = GridDefinition::for('vlans-show-all-grid', 'vlans/show_all');
        $grid->column('id')->type(ColumnType::Number)->filterable();
        $grid->column('name')->filterable()->searchable();

        $state = new GridState(filter: new ParsedFilter(
            new Filter([new Condition('id', FilterOperator::Eq, $wanted->id)], FilterMatch::All),
        ));

        $reader = PayloadReader::of(
            GridQuery::load($grid, app(VlansOverview::class)->query(), $state)->toUiArray(),
        );

        $this->assertCount(1, $reader->rows());
        $this->assertSame('Správa', $reader->rows()[0]['name'] ?? null);
    }

    public function test_an_underscore_in_the_search_is_a_character_not_a_wildcard(): void
    {
        $this->users('Ab', 'A_b');

        $reader = $this->load(new GridState(search: 'a_b'));

        $this->assertCount(1, $reader->rows());
    }

    public function test_a_summary_counts_the_whole_filtered_result_not_the_page(): void
    {
        $this->users('Adamec', 'Bartoš', 'Cejp');

        $grid = $this->grid();
        $grid->column('id')->orderable()->type(ColumnType::Number)->filterable()->summary(Summary::Count);

        $payload = GridQuery::load($grid, User::query(), new GridState(perPage: 1))->toUiArray();
        $reader = PayloadReader::of($payload);

        $this->assertCount(1, $reader->rows());
        $this->assertSame(3, $reader->integerIn('summaries', 'id'));
    }

    public function test_sorting_follows_the_column_the_state_names(): void
    {
        $this->users('Cejp', 'Adamec', 'Bartoš');

        $down = $this->load(new GridState(sort: [new Sorting('surname', SortDirection::Desc)]));

        $this->assertSame(['Cejp', 'Bartoš', 'Adamec'], array_column($down->rows(), 'surname'));
    }

    public function test_the_filter_narrows_the_result_and_search_looks_inside_it(): void
    {
        $this->users('Adamec', 'Adamcová', 'Bartoš');

        $filter = new ParsedFilter(new Filter([
            new Condition('surname', FilterOperator::Contains, 'adam'),
        ]));

        $this->assertCount(2, $this->load(new GridState(filter: $filter))->rows());
        $this->assertCount(
            1,
            $this->load(new GridState(filter: $filter, search: 'cová'))->rows(),
        );
    }

    public function test_any_means_any_and_all_means_all(): void
    {
        $this->users('Adamec', 'Bartoš', 'Cejp');

        $either = new ParsedFilter(new Filter([
            new Condition('surname', FilterOperator::Eq, 'Adamec'),
            new Condition('surname', FilterOperator::Eq, 'Cejp'),
        ], FilterMatch::Any));

        $both = new ParsedFilter(new Filter([
            new Condition('surname', FilterOperator::Eq, 'Adamec'),
            new Condition('surname', FilterOperator::Eq, 'Cejp'),
        ]));

        $this->assertCount(2, $this->load(new GridState(filter: $either))->rows());
        $this->assertCount(0, $this->load(new GridState(filter: $both))->rows());
    }

    /** Hledá se v identifikátorech, ne ve větách — i mimo textové sloupce. */
    public function test_search_reaches_columns_that_are_not_text(): void
    {
        $this->users('Adamec', 'Bartoš');

        $this->assertCount(1, $this->load(new GridState(search: 'u1'))->rows());
    }

    public function test_only_the_declared_columns_are_read_from_the_database(): void
    {
        $this->users('Adamec');

        $rows = GridQuery::load($this->grid(), User::query(), new GridState)->currentRows();

        $this->assertInstanceOf(Collection::class, $rows);
        $this->assertCount(1, $rows);

        foreach ($rows as $row) {
            $this->assertInstanceOf(User::class, $row);
            $this->assertArrayNotHasKey('application_password', $row->getAttributes());
        }
    }
}
