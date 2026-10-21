<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Models\GridView;
use App\Models\User;
use App\Ui\Grid\ColumnType;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\SortDirection;
use App\Ui\Grid\Views\GridViews;
use App\Ui\Grid\Views\SavedView;
use App\Ui\Grid\Views\ViewKind;
use App\Ui\Grid\Views\ViewVisibility;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uložené pohledy (kapitola 5.2.4).
 *
 * Nahrazují `filter_queries`, které ukládaly aliasy tabulek ze SQL,
 * číselné kódy operátorů a čtyři souběžná pole bez vlastníka.
 */
class SavedViewTest extends TestCase
{
    use RefreshDatabase;

    private function grid(): GridDefinition
    {
        $grid = GridDefinition::for('members-show-all-grid', 'members/show_all');
        $grid->column('id')->orderable()->type(ColumnType::Number)->filterable();
        $grid->column('surname')->orderable()->filterable();
        $grid->column('balance')->type(ColumnType::Number)->filterable();
        $grid->column('comment')->hiddenByDefault();

        return $grid;
    }

    public function test_a_view_carries_filter_columns_sorting_and_page_size_together(): void
    {
        $state = SavedView::stateFor($this->grid(), [
            'v' => 1,
            'filter' => ['match' => 'all', 'conditions' => [
                ['field' => 'balance', 'op' => 'lt', 'value' => 0],
            ]],
            'columns' => ['surname', 'balance'],
            'sort' => [['field' => 'surname', 'dir' => 'desc']],
            'per_page' => 25,
        ]);

        $this->assertTrue($state->filter->isComplete());
        $this->assertSame(['surname', 'balance'], $state->columns);
        $this->assertSame(SortDirection::Desc, $state->sort[0]->direction);
        $this->assertSame(25, $state->perPage);
    }

    /** Pohled přečkal změnu gridu, takže se měří proti dnešní deklaraci. */
    public function test_a_view_that_names_what_the_grid_no_longer_has_loads_incomplete(): void
    {
        $state = SavedView::stateFor($this->grid(), [
            'v' => 1,
            'filter' => ['match' => 'all', 'conditions' => [
                ['field' => 'town_id', 'op' => 'in', 'value' => [3, 7]],
                ['field' => 'id', 'op' => 'gt', 'value' => 10],
            ]],
            'columns' => ['surname', 'town'],
            'sort' => [['field' => 'town', 'dir' => 'asc']],
        ]);

        $this->assertFalse($state->filter->isComplete());
        $this->assertCount(1, $state->filter->filter->conditions);
        $this->assertSame(['surname'], $state->columns);
        $this->assertSame([], $state->sort);
    }

    public function test_the_draft_is_what_the_reader_last_had_and_it_wins(): void
    {
        $user = User::factory()->create();

        GridView::factory()->for($user)->create(['is_default' => true, 'name' => 'Dlužníci']);
        $draft = GridView::factory()->for($user)->draft()->create();

        $this->assertTrue(
            GridViews::applying('members-show-all-grid', (int) $user->id)?->is($draft),
        );
    }

    public function test_without_a_view_of_their_own_the_reader_gets_the_organisation_default(): void
    {
        $user = User::factory()->create();
        $shared = GridView::factory()->shared()->create(['is_org_default' => true]);

        $this->assertTrue(
            GridViews::applying('members-show-all-grid', (int) $user->id)?->is($shared),
        );
        $this->assertNull(GridViews::applying('devices-grid', (int) $user->id));
    }

    public function test_one_reader_has_one_draft_and_one_default_per_grid(): void
    {
        $user = User::factory()->create();
        GridView::factory()->for($user)->draft()->create();

        $this->expectException(QueryException::class);

        GridView::factory()->for($user)->draft()->create();
    }

    public function test_a_private_view_belongs_to_its_owner_alone(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        GridView::factory()->for($owner)->create(['name' => 'Moje']);
        GridView::factory()->shared()->create(['name' => 'Týmové']);

        $this->assertSame(
            ['Týmové'],
            GridView::query()->visibleTo((int) $other->id)->pluck('name')->all(),
        );
        $this->assertCount(2, GridView::query()->visibleTo((int) $owner->id)->get());
    }

    /** Pohled o SQL neví nic — nese jména polí, ne aliasy tabulek. */
    public function test_what_is_stored_is_field_names_not_table_aliases(): void
    {
        $view = GridView::factory()->create([
            'definition' => SavedView::stateFor($this->grid(), [
                'filter' => ['match' => 'all', 'conditions' => [
                    ['field' => 'balance', 'op' => 'lt', 'value' => 0],
                ]],
            ])->toArray(),
        ]);

        $value = DB::table('grid_views')->where('id', $view->id)->value('definition');
        $this->assertIsString($value);

        $stored = $value;
        $decoded = json_decode($stored, true);
        $this->assertIsArray($decoded);
        $this->assertIsArray($decoded['filter']);
        // `jsonb` si pořadí klíčů přerovnává samo, takže se porovnává obsah.
        $this->assertEquals(
            [['field' => 'balance', 'op' => 'lt', 'value' => 0]],
            $decoded['filter']['conditions'],
        );
        $this->assertStringNotContainsString('tables', $stored);
        $this->assertSame(SavedView::VERSION, $decoded['v']);
    }

    public function test_a_shared_view_without_an_owner_is_the_one_the_administrator_keeps(): void
    {
        // Továrna nechává sloupce s výchozí hodnotou na databázi (F2.2),
        // takže čerstvě vytvořený model je ještě nezná.
        $shared = GridView::factory()->shared()->create()->fresh();

        $this->assertNotNull($shared);
        $this->assertNull($shared->user_id);
        $this->assertSame(ViewVisibility::Shared, $shared->visibility);
        $this->assertSame(ViewKind::Saved, $shared->kind);
    }
}
