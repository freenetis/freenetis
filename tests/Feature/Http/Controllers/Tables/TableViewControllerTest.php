<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Tables;

use App\Domain\Tables\Actions\SaveTableView;
use App\Exceptions\Conflict;
use App\Models\TableView;
use App\Models\TableViewDefault;
use App\Models\User;
use Database\Factories\TableViewFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `table-views/{table}`: a reader's own saved views of a listing and the public ones, and the one it opens with.
 */
class TableViewControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private const string PUBLISH = 'filter_queries.edit';

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->getJson('/app/v1/table-views/members')->assertUnauthorized();
        $this->postJson('/app/v1/table-views/members', [])->assertUnauthorized();
    }

    public function test_a_listing_that_keeps_no_views_is_not_there(): void
    {
        $reader = $this->userWith('members.view');

        $this->actingAs($reader)->getJson('/app/v1/table-views/members.contacts')->assertNotFound();
        $this->actingAs($reader)->getJson('/app/v1/table-views/nothing')->assertNotFound();
    }

    public function test_the_views_are_read_by_the_right_to_read_the_listing(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/table-views/members')->assertForbidden();
        $this->actingAs($this->userWith())->postJson('/app/v1/table-views/members', $this->asked('Moje'))->assertForbidden();
    }

    public function test_a_reader_reads_their_own_views_first_then_the_public_ones(): void
    {
        $reader = $this->userWith('members.view');
        $other = $this->userWith('members.view');
        TableView::factory()->for($reader)->createOne(['name' => 'Moje']);
        TableView::factory()->for($other)->public()->createOne(['name' => 'Aaa veřejný']);
        TableView::factory()->for($other)->createOne(['name' => 'Cizí soukromý']);
        TableView::factory()->for($reader)->createOne(['name' => 'Jiný výpis', 'table' => 'members.tickets']);

        $this->index($reader)
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Moje', 'Aaa veřejný'])
            ->assertJsonPath('data.*.mine', [true, false])
            ->assertJsonPath('data.*.actions', [['update', 'delete'], []])
            ->assertJsonPath('meta.actions', ['create'])
            ->assertJsonPath('meta.default_view', null);
    }

    public function test_the_answers_keep_to_the_contract(): void
    {
        $publisher = $this->userWith('members.view', self::PUBLISH);
        TableView::factory()->for($publisher)->createOne(['definition' => [
            ...TableViewFactory::registered('1'),
            'filters' => [['name' => 'gone', 'conditions' => []]],
            'columns' => ['shown' => ['town'], 'hidden' => []],
        ]]);
        TableView::factory()->public()->createOne(['is_public_default' => true]);

        ContractSchema::assertMatches('app/tableViews', (string) $this->index($publisher)->assertOk()->getContent());
        ContractSchema::assertMatches('app/tableViewSaved', (string) $this->save($publisher, $this->asked('Nový'))->assertCreated()->getContent());
    }

    public function test_a_view_comes_as_the_listing_will_use_it_for_the_reader(): void
    {
        $reader = $this->userWith('members.view');
        TableView::factory()->for($reader)->createOne(['definition' => [
            ...TableViewFactory::registered('1'),
            'filters' => [
                ['name' => 'entrance_date', 'conditions' => [['operation' => 'gt', 'value' => '2020-01-01']]],
                ['name' => 'registration', 'conditions' => [['operation' => 'is', 'value' => '1']]],
            ],
        ]]);

        $this->index($reader)
            ->assertJsonPath('data.0.definition.filters', [['name' => 'registration', 'conditions' => [['operation' => 'is', 'value' => '1']]]])
            ->assertJsonPath('data.0.dropped.0.kind', 'filter')
            ->assertJsonPath('data.0.dropped.0.name', 'entrance_date');

        $this->index($this->grant($reader, 'members.entrance_date.view'))->assertJsonPath('data.0.dropped', []);
    }

    public function test_the_listing_opens_with_the_readers_own_default_else_the_public_one(): void
    {
        $reader = $this->userWith('members.view');
        $public = TableView::factory()->public()->createOne(['is_public_default' => true]);
        $own = TableView::factory()->for($reader)->createOne();

        $this->index($reader)->assertJsonPath('meta.default_view', $public->id);

        $this->index($reader)->assertJsonPath('meta.own_default', null);

        $this->choose($reader, $own->id)->assertNoContent();
        $this->index($reader)->assertJsonPath('meta.default_view', $own->id)->assertJsonPath('meta.own_default', $own->id);

        $this->choose($reader, $public->id)->assertNoContent();
        $this->index($reader)->assertJsonPath('meta.default_view', $public->id)->assertJsonPath('meta.own_default', $public->id);
        $this->assertSame(1, TableViewDefault::query()->count());

        $this->choose($reader, null)->assertNoContent();
        $this->index($reader)->assertJsonPath('meta.default_view', $public->id)->assertJsonPath('meta.own_default', null);
    }

    public function test_a_reader_opens_with_a_view_they_can_see_and_only_of_that_listing(): void
    {
        $reader = $this->userWith('members.view');

        $this->choose($reader, TableView::factory()->createOne()->id)->assertJsonValidationErrors('view');
        $this->choose($reader, TableView::factory()->for($reader)->createOne(['table' => 'members.tickets'])->id)
            ->assertJsonValidationErrors('view');
        $this->choose($reader, TableView::factory()->public()->createOne()->id)->assertNoContent();
    }

    public function test_a_view_saved_is_the_readers_own_and_may_be_their_default(): void
    {
        $reader = $this->userWith('members.view');

        $this->save($reader, [...$this->asked('Moje'), 'default' => true])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Moje')
            ->assertJsonPath('data.mine', true)
            ->assertJsonPath('data.is_public', false)
            ->assertJsonPath('meta.message', 'The view has been saved.');

        $view = TableView::query()->sole();
        $this->assertSame($reader->id, $view->user_id);
        $this->assertSame(1, $view->definition['v']);
        $this->index($reader)->assertJsonPath('meta.default_view', $view->id);
    }

    public function test_a_view_holds_the_columns_only_when_asked(): void
    {
        $reader = $this->userWith('members.view');
        $view = $this->asked('Bez sloupců');
        $view['definition']['columns'] = null;

        $this->save($reader, $view)->assertCreated()->assertJsonPath('data.definition.columns', null);

        $view = $this->asked('Půl sloupců');
        $view['definition']['columns'] = ['shown' => []];
        $this->save($reader, $view)->assertJsonValidationErrors('definition.columns');
    }

    public function test_a_view_asking_what_the_listing_does_not_offer_the_reader_is_refused(): void
    {
        $reader = $this->userWith('members.view');
        $view = $this->asked('Moje');
        $view['definition']['filters'] = [['name' => 'entrance_date', 'conditions' => [['operation' => 'gt', 'value' => '2020-01-01']]]];

        $this->save($reader, $view)->assertJsonValidationErrors('definition');

        $view['definition']['filters'] = [['name' => 'registration', 'conditions' => [['operation' => 'is', 'value' => 'maybe']]]];
        $this->save($reader, $view)->assertJsonValidationErrors('definition');

        $view['definition']['filters'] = [];
        $view['definition']['per_page'] = 30;
        $this->save($reader, $view)->assertJsonValidationErrors('definition');

        $view['definition']['per_page'] = '50';
        $this->save($reader, $view)->assertJsonValidationErrors('definition.per_page');
    }

    public function test_a_name_taken_meanwhile_is_said_to_be_taken(): void
    {
        $reader = $this->userWith('members.view');
        TableView::factory()->for($reader)->createOne(['name' => 'Moje']);

        $this->expectException(Conflict::class);
        $this->expectExceptionMessage('You already have a view of this name for this listing.');

        new SaveTableView()->handle(new TableView(['table' => 'members', 'user_id' => $reader->id]), [
            'name' => 'Moje',
            'definition' => TableViewFactory::registered('1'),
        ]);
    }

    public function test_one_reader_names_each_view_of_a_listing_differently(): void
    {
        $reader = $this->userWith('members.view');
        TableView::factory()->for($reader)->createOne(['name' => 'Moje']);

        $this->save($reader, $this->asked('Moje'))->assertJsonValidationErrors('name');
        $this->save($this->userWith('members.view'), $this->asked('Moje'))->assertCreated();
    }

    public function test_only_a_reader_with_the_right_publishes_a_view(): void
    {
        $this->save($this->userWith('members.view'), [...$this->asked('Pro všechny'), 'is_public' => true])->assertForbidden();

        $publisher = $this->userWith('members.view', self::PUBLISH);
        $this->index($publisher)->assertJsonPath('meta.actions', ['create', 'publish']);
        $this->save($publisher, [...$this->asked('Pro všechny'), 'is_public_default' => true])
            ->assertJsonValidationErrors('is_public_default');
        $this->save($publisher, [...$this->asked('Pro všechny'), 'is_public' => true, 'is_public_default' => true])
            ->assertCreated()
            ->assertJsonPath('data.is_public_default', true);
    }

    public function test_a_new_public_default_takes_the_place_of_the_old_one(): void
    {
        $publisher = $this->userWith('members.view', self::PUBLISH);
        $old = TableView::factory()->public()->createOne(['is_public_default' => true]);

        $this->save($publisher, [...$this->asked('Nový'), 'is_public' => true, 'is_public_default' => true])->assertCreated();

        $this->assertFalse($old->refresh()->is_public_default);
    }

    public function test_the_owner_changes_their_own_view_and_nobody_else_reaches_it(): void
    {
        $reader = $this->userWith('members.view');
        $view = TableView::factory()->for($reader)->createOne(['name' => 'Moje']);

        $this->change($reader, $view, ['name' => 'Přejmenovaná'])->assertOk()->assertJsonPath('data.name', 'Přejmenovaná');
        $this->change($this->userWith('members.view', self::PUBLISH), $view, ['name' => 'Cizí'])->assertNotFound();
        $this->actingAs($this->userWith('members.view'))->deleteJson("/app/v1/table-views/members/{$view->id}")->assertNotFound();
        $this->actingAs($reader)->putJson("/app/v1/table-views/members.tickets/{$view->id}", ['name' => 'Jinde'])->assertNotFound();
    }

    public function test_a_public_view_is_changed_only_with_the_right_even_by_its_owner(): void
    {
        $owner = $this->userWith('members.view');
        $view = TableView::factory()->for($owner)->public()->createOne();

        $this->change($owner, $view, ['name' => 'Jinak'])->assertForbidden();
        $this->actingAs($owner)->deleteJson("/app/v1/table-views/members/{$view->id}")->assertForbidden();
        $this->change($this->userWith('members.view', self::PUBLISH), $view, ['name' => 'Jinak'])->assertOk();
        $this->change($owner, TableView::factory()->for($owner)->createOne(), ['is_public' => true])->assertForbidden();
    }

    public function test_a_public_view_is_deleted_only_with_the_right_to_delete(): void
    {
        $view = TableView::factory()->public()->createOne();

        $this->actingAs($this->userWith('members.view', self::PUBLISH))->deleteJson("/app/v1/table-views/members/{$view->id}")->assertForbidden();
        $this->actingAs($this->userWith('members.view', 'filter_queries.delete'))->deleteJson("/app/v1/table-views/members/{$view->id}")->assertOk();
    }

    public function test_a_publisher_takes_the_public_default_back(): void
    {
        $view = TableView::factory()->public()->createOne(['is_public_default' => true]);

        $this->change($this->userWith('members.view', self::PUBLISH), $view, ['is_public_default' => false])
            ->assertOk()
            ->assertJsonPath('data.is_public', true)
            ->assertJsonPath('data.is_public_default', false);
        $this->change($this->userWith('members.view'), $view, ['is_public_default' => true])->assertForbidden();
    }

    public function test_a_view_made_private_again_is_nobody_elses_default(): void
    {
        $owner = $this->userWith('members.view', self::PUBLISH);
        $reader = $this->userWith('members.view');
        $view = TableView::factory()->for($owner)->public()->createOne(['is_public_default' => true]);
        TableViewDefault::factory()->for($reader)->createOne(['table_view_id' => $view->id]);
        TableViewDefault::factory()->for($owner)->createOne(['table_view_id' => $view->id]);

        $this->change($owner, $view, ['is_public' => false])->assertOk()->assertJsonPath('data.is_public_default', false);

        $this->index($reader)->assertJsonPath('data', [])->assertJsonPath('meta.default_view', null);
        $this->index($owner)->assertJsonPath('meta.default_view', $view->id);
    }

    public function test_a_view_without_an_owner_stays_public(): void
    {
        $view = TableView::factory()->public()->createOne(['user_id' => null]);

        $this->change($this->userWith('members.view', self::PUBLISH), $view, ['is_public' => false])
            ->assertJsonValidationErrors('is_public');
    }

    public function test_a_deleted_view_is_nobodys_default_any_more(): void
    {
        $reader = $this->userWith('members.view');
        $view = TableView::factory()->for($reader)->createOne();
        TableViewDefault::factory()->for($reader)->createOne(['table_view_id' => $view->id]);

        $this->actingAs($reader)->deleteJson("/app/v1/table-views/members/{$view->id}")
            ->assertOk()
            ->assertJsonPath('meta.message', 'The view has been deleted.');

        $this->assertSame(0, TableView::query()->count() + TableViewDefault::query()->count());
    }

    /** @return array{name: string, definition: array<string, mixed>} */
    private function asked(string $name): array
    {
        return ['name' => $name, 'definition' => [
            'sort' => '-id',
            'search' => 'nová',
            'filters' => [['name' => 'registration', 'conditions' => [['operation' => 'is', 'value' => '1']]]],
            'columns' => ['shown' => [], 'hidden' => ['town']],
            'per_page' => 50,
        ]];
    }

    /** @return TestResponse<JsonResponse> */
    private function index(User $reader): TestResponse
    {
        return $this->actingAs($reader)->getJson('/app/v1/table-views/members');
    }

    /**
     * @param  array<string, mixed>  $view
     * @return TestResponse<JsonResponse>
     */
    private function save(User $reader, array $view): TestResponse
    {
        return $this->actingAs($reader)->postJson('/app/v1/table-views/members', $view);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return TestResponse<JsonResponse>
     */
    private function change(User $reader, TableView $view, array $changes): TestResponse
    {
        return $this->actingAs($reader)->putJson("/app/v1/table-views/members/{$view->id}", $changes);
    }

    /** @return TestResponse<JsonResponse> */
    private function choose(User $reader, ?int $view): TestResponse
    {
        return $this->actingAs($reader)->putJson('/app/v1/table-views/members/default', ['view' => $view]);
    }
}
