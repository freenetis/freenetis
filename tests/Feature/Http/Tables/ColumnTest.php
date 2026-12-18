<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Column;
use App\Models\Enums\TicketState;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\QueryBuilder\AllowedSort;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class ColumnTest extends TestCase
{
    use AsksTables;
    use RefreshDatabase;
    use UserWithPermissions;

    #[DataProvider('types')]
    public function test_a_column_of_every_type_describes_itself(string $type): void
    {
        $column = Column::{$type}('price');

        $this->assertInstanceOf(Column::class, $column);
        $this->assertSame('price', $column->name);
        $this->assertSame([
            'name' => 'price',
            'label' => 'Cena',
            'type' => $type,
            'sortable' => false,
            'searchable' => false,
            'visible' => true,
            'hideable' => false,
        ], $column->toMeta('Cena'));
    }

    /** @return array<string, array{string}> */
    public static function types(): array
    {
        return [
            'text' => ['text'], 'number' => ['number'], 'money' => ['money'], 'date' => ['date'],
            'datetime' => ['datetime'], 'boolean' => ['boolean'], 'badge' => ['badge'], 'link' => ['link'],
        ];
    }

    public function test_what_a_column_allows_shows_in_its_description(): void
    {
        $meta = Column::text('title')->sortable()->searchable()->hiddenByDefault()->toMeta('Název');

        $this->assertTrue($meta['sortable']);
        $this->assertTrue($meta['searchable']);
        $this->assertFalse($meta['visible']);
        $this->assertTrue($meta['hideable']);
    }

    public function test_a_column_is_always_shown_unless_the_reader_may_hide_it(): void
    {
        $this->assertFalse(Column::text('title')->toMeta('Název')['hideable']);
        $this->assertTrue(Column::text('title')->hideable()->toMeta('Název')['hideable']);
    }

    /** The database column behind a sort or a search is the backend's own business. */
    public function test_the_column_sorted_or_searched_instead_stays_out_of_the_description(): void
    {
        $meta = Column::text('type_name')->sortable(by: 'type')->searchable(in: 'name')->toMeta('Druh');

        $this->assertSame(
            ['name' => 'type_name', 'label' => 'Druh', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'visible' => true, 'hideable' => false],
            $meta,
        );
    }

    public function test_a_badge_takes_its_options_from_an_enum_or_a_list(): void
    {
        $fromEnum = $this->in('cs', static fn (): array => Column::badge('state')->options(TicketState::class)->toMeta('Stav'));
        $fromList = Column::badge('priority')->options([1 => 'Nízká', 3 => 'Vysoká'])->toMeta('Priorita');

        $this->assertIsArray($fromEnum['options']);
        $this->assertContains(['value' => 8, 'label' => 'Čeká', 'tone' => 'warning'], $fromEnum['options']);
        $this->assertSame(
            [['value' => 1, 'label' => 'Nízká'], ['value' => 3, 'label' => 'Vysoká']],
            $fromList['options'],
        );
    }

    public function test_a_link_names_the_resource_and_the_key_of_its_record(): void
    {
        $this->assertSame(
            ['resource' => 'tickets', 'key' => 'id'],
            Column::link('title')->to('tickets')->toMeta('Název')['link'],
        );
        $this->assertSame(
            ['resource' => 'members', 'key' => 'member_id'],
            Column::link('member_name')->to('members', key: 'member_id')->toMeta('Člen')['link'],
        );
    }

    /** A reader who may not read the target gets the cell as text and no address to build. */
    public function test_a_link_the_reader_may_not_follow_becomes_text(): void
    {
        $meta = Column::link('member_name')->to('members', key: 'member_id', allowed: false)->toMeta('Člen');

        $this->assertSame('text', $meta['type']);
        $this->assertArrayNotHasKey('link', $meta);
    }

    public function test_a_column_that_is_not_sortable_or_searchable_offers_neither(): void
    {
        $this->assertNull(Column::text('comment')->sort());
        $this->assertNull(Column::text('comment')->searchColumn());
        $this->assertInstanceOf(AllowedSort::class, Column::text('title')->sortable()->sort());
        $this->assertSame('title', Column::text('title')->searchable()->searchColumn());
        $this->assertSame('name', Column::text('title')->searchable(in: 'name')->searchColumn());
    }

    public function test_it_sorts_both_ways_and_by_several_columns(): void
    {
        TicketProbeTable::$columns = static fn (): array => [
            Column::number('id')->sortable(),
            Column::text('title')->sortable(),
            Column::number('priority')->sortable(),
        ];
        $this->tickets(['b' => ['priority' => 1], 'a' => ['priority' => 2], 'c' => ['priority' => 1]]);
        $table = TicketProbeTable::for($this->userWith());

        $this->assertSame(['b', 'a', 'c'], $this->ask($table, Ticket::query(), [], 'title'));
        $this->assertSame(['a', 'b', 'c'], $this->ask($table, Ticket::query(), ['sort' => 'title'], 'title'));
        $this->assertSame(['c', 'b', 'a'], $this->ask($table, Ticket::query(), ['sort' => '-title'], 'title'));
        $this->assertSame(['c', 'b', 'a'], $this->ask($table, Ticket::query(), ['sort' => 'priority,-title'], 'title'));
    }

    /** A translated cell cannot be ordered by the database, so it is ordered by the column it stands for. */
    public function test_a_column_sorted_by_another_orders_by_that_one(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::text('type_name')->sortable(by: 'type')];
        $this->tickets(['b' => ['type' => 30], 'a' => ['type' => 10], 'c' => ['type' => 20]]);
        $table = TicketProbeTable::for($this->userWith());

        $this->assertSame(['a', 'c', 'b'], $this->ask($table, Ticket::query(), ['sort' => 'type_name'], 'title'));
        $this->assertSame(['b', 'c', 'a'], $this->ask($table, Ticket::query(), ['sort' => '-type_name'], 'title'));
        // The database column itself is not a name the address may use.
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['sort' => 'type']));
    }

    public function test_a_column_that_is_not_sortable_refuses_the_sort(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('title')];
        $table = TicketProbeTable::for($this->userWith());

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['sort' => 'title']));
        $this->assertSame(200, $this->statusOf($table, Ticket::query(), ['sort' => 'id']));
    }

    public function test_the_search_looks_into_every_searchable_column_and_no_other(): void
    {
        TicketProbeTable::$columns = static fn (): array => [
            Column::number('id')->sortable(),
            Column::text('title')->searchable(),
            Column::text('reporter')->searchable(in: 'name'),
            Column::text('comment'),
        ];
        $this->tickets([
            'Router' => ['name' => 'Jan', 'comment' => 'kabel'],
            'Anténa' => ['name' => 'Routerová', 'comment' => 'kabel'],
            'Kabel' => ['name' => 'Petr', 'comment' => 'router'],
        ]);
        $table = TicketProbeTable::for($this->userWith());

        $this->assertSame(['Router', 'Anténa'], $this->ask($table, Ticket::query(), ['filter' => ['search' => 'ROUTER']], 'title'));
        $this->assertSame(['Kabel'], $this->ask($table, Ticket::query(), ['filter' => ['search' => 'kab']], 'title'));
    }

    /** What the reader typed is looked for as it stands, wildcards of the database included. */
    public function test_the_search_takes_wildcards_and_commas_literally(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('title')->searchable()];
        $this->tickets(['100% jistě' => [], '100 kusů' => [], 'a_b' => [], 'axb' => [], 'jedna, dvě' => [], 'jedna' => []]);
        $table = TicketProbeTable::for($this->userWith());

        $this->assertSame(['100% jistě'], $this->ask($table, Ticket::query(), ['filter' => ['search' => '100%']], 'title'));
        $this->assertSame(['a_b'], $this->ask($table, Ticket::query(), ['filter' => ['search' => 'a_b']], 'title'));
        $this->assertSame(['jedna, dvě'], $this->ask($table, Ticket::query(), ['filter' => ['search' => 'jedna, d']], 'title'));
    }

    public function test_an_empty_search_leaves_the_listing_whole(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('title')->searchable()];
        $this->tickets(['a' => [], 'b' => []]);

        $rows = $this->ask(TicketProbeTable::for($this->userWith()), Ticket::query(), ['filter' => ['search' => '']], 'title');

        $this->assertSame(['a', 'b'], $rows);
    }

    public function test_a_table_with_nothing_to_search_takes_no_search(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('title')];

        $status = $this->statusOf(TicketProbeTable::for($this->userWith()), Ticket::query(), ['filter' => ['search' => 'x']]);

        $this->assertSame(400, $status);
    }

    /** A column behind a right is not declared for a reader without it: not shown, not sorted, not searched. */
    public function test_a_column_the_reader_may_not_have_is_not_declared_at_all(): void
    {
        TicketProbeTable::$columns = static fn (): array => [
            Column::number('id')->sortable(),
            Column::text('title'),
            Column::text('name')->sortable()->searchable()->when(false),
        ];
        $this->tickets(['a' => ['name' => 'Jan']]);
        $table = TicketProbeTable::for($this->userWith());

        $this->assertFalse(Column::text('name')->when(false)->isDeclared());
        $this->assertTrue(Column::text('name')->when(true)->isDeclared());
        $this->assertSame(['id', 'title'], $this->namesOf($table->meta()['columns']));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['sort' => 'name']));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['columns' => 'id,name']));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['search' => 'Jan']]));
    }
}
