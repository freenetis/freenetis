<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Network;

use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Table;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/vlans/filters/{filter}/values` and the values picked under `one_of` and `not_one_of`.
 */
class VlanFilterValueTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
        $this->reader = $this->userWith('vlans.vlan.view');
    }

    public function test_it_lists_the_values_of_a_column_with_how_many_rows_hold_each(): void
    {
        foreach ([[20, 'Kamery'], [10, 'Klienti'], [30, 'Klienti']] as [$tag, $name]) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag, 'name' => $name]);
        }

        $tags = $this->values('tag_802_1q')->assertOk();
        ContractSchema::assertMatches('app/filterValues', (string) $tags->getContent());
        $this->assertSame([
            'data' => [['value' => '10', 'count' => 1], ['value' => '20', 'count' => 1], ['value' => '30', 'count' => 1]],
            'meta' => ['complete' => true],
        ], $tags->json());

        $this->assertSame([['value' => 'Kamery', 'count' => 1], ['value' => 'Klienti', 'count' => 2]], $this->values('name')->json('data'));
    }

    /** As Excel does: what the rest of the address asks holds, what is picked under the filter itself does not. */
    public function test_the_rest_of_the_question_narrows_the_values_but_not_what_is_picked_of_them(): void
    {
        foreach ([[10, 'Klienti'], [20, 'Klienti'], [30, 'Kamery'], [40, 'Správa']] as [$tag, $name]) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag, 'name' => $name]);
        }

        $this->assertSame(['10', '20'], $this->listed('tag_802_1q', 'filter[name][one_of][0]=Klienti'));
        $this->assertSame(['10', '20'], $this->listed('tag_802_1q', 'filter[search]=klient'));
        $this->assertSame(['10', '20', '30', '40'], $this->listed('tag_802_1q', 'filter[tag_802_1q][one_of][0]=10'));
        $this->assertSame(['30', '40'], $this->listed('tag_802_1q', 'filter[tag_802_1q][gte][0]=25&filter[tag_802_1q][not_one_of][0]=40'));
    }

    public function test_an_archived_row_counts_only_where_the_archive_is_asked(): void
    {
        Vlan::factory()->createOne(['tag_802_1q' => 10]);
        Vlan::factory()->createOne(['tag_802_1q' => 20])->delete();
        $archive = $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived');

        $this->assertSame(['10'], $this->listed('tag_802_1q', reader: $archive));
        $this->assertSame(['20'], $this->listed('tag_802_1q', 'filter[archive][is][0]=archived', $archive));
    }

    /** A blank and a text of spaces are nothing to the reader, as an address cannot ask them otherwise. */
    public function test_nothing_in_the_column_is_one_value_last(): void
    {
        foreach ([null, '', '  ', 'Hosté', ' Hosté '] as $tag => $name) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag + 1, 'name' => $name]);
        }

        $this->assertSame(
            [['value' => 'Hosté', 'count' => 2], ['value' => null, 'count' => 3]],
            $this->values('name')->json('data'),
        );
    }

    public function test_what_is_typed_narrows_the_values_and_too_many_are_said_to_be_more(): void
    {
        foreach (range(1, Table::MOST_VALUES + 1) as $tag) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag, 'name' => 'V'.$tag]);
        }

        $all = $this->values('tag_802_1q')->assertOk();
        $this->assertCount(Table::MOST_VALUES, (array) $all->json('data'));
        $this->assertFalse($all->json('meta.complete'));

        $this->assertSame(['10', '100', '101'], $this->listed('tag_802_1q', 'q=10'));
        $this->assertTrue($this->values('tag_802_1q', 'q=10')->json('meta.complete'));
    }

    public function test_only_a_filter_offering_its_values_to_a_reader_of_the_listing_answers(): void
    {
        $this->getJson('/app/v1/vlans/filters/tag_802_1q/values')->assertUnauthorized();
        $this->values('tag_802_1q', reader: $this->userWith('members.view'))->assertForbidden();
        $this->values('id')->assertNotFound();
        $this->values('archive', reader: $this->userWith('vlans.vlan.view', 'vlans.vlan.view_archived'))->assertNotFound();
        $this->values('nothing')->assertNotFound();

        app(Settings::class)->set(Module::Networks->setting(), false);
        $this->values('tag_802_1q')->assertNotFound();
    }

    public function test_the_listing_says_which_filters_offer_values_and_asks_them_first(): void
    {
        $filters = collect((array) $this->actingAs($this->reader)->getJson('/app/v1/vlans')->assertOk()->json('meta.filters'))->keyBy('name')->all();

        $this->assertTrue(data_get($filters, 'tag_802_1q.values'));
        $this->assertSame(['one_of', 'not_one_of', 'eq', 'neq', 'lt', 'lte', 'gt', 'gte'], data_get($filters, 'tag_802_1q.operations'));
        $this->assertSame(['one_of', 'not_one_of', 'contains', 'not_contains', 'is', 'is_not'], data_get($filters, 'name.operations'));
        $this->assertNull(data_get($filters, 'id.values'));
        $this->assertSame(['eq', 'neq', 'lt', 'lte', 'gt', 'gte', 'one_of', 'not_one_of'], data_get($filters, 'id.operations'));
    }

    public function test_picked_values_are_any_of_them_and_the_other_conditions_still_hold(): void
    {
        foreach ([10, 20, 30, 40] as $tag) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag]);
        }

        $this->assertSame([10, 30], $this->tags('filter[tag_802_1q][one_of][0]=10&filter[tag_802_1q][one_of][1]=30'));
        $this->assertSame([30], $this->tags('filter[tag_802_1q][one_of][0]=10&filter[tag_802_1q][one_of][1]=30&filter[tag_802_1q][gt][0]=10'));
        $this->assertSame([20, 40], $this->tags('filter[tag_802_1q][not_one_of][0]=10&filter[tag_802_1q][not_one_of][1]=30'));
        $this->assertSame([10], $this->tags('filter[tag_802_1q][one_of][0]=10,0'));
        $this->assertSame([], $this->tags('filter[tag_802_1q][one_of][0]=99999999999'));
        $this->read('filter[tag_802_1q][one_of][0]=deset')->assertStatus(400);
    }

    /** A text is picked as it stands, without the outer spaces an address loses; a VLAN without a name is none of them. */
    public function test_picked_texts_match_whole_and_leave_a_blank_row_to_none_of_them(): void
    {
        foreach ([[1, ' Hosté '], [2, 'hosté'], [3, null], [4, 'Kamery, staré']] as [$tag, $name]) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag, 'name' => $name]);
        }

        $this->assertSame([1], $this->tags('filter[name][one_of][0]=Hosté'));
        $this->assertSame([4], $this->tags('filter[name][one_of][0]='.rawurlencode('Kamery, staré')));
        $this->assertSame([2, 3, 4], $this->tags('filter[name][not_one_of][0]=Hosté'));
    }

    /** Laravel trims more than spaces off what the reader sends; a value is listed as it will be asked. */
    public function test_a_value_is_listed_without_what_the_address_would_trim_off_it(): void
    {
        foreach (["Hosté\t", "\u{00A0}Hosté", "\t", "\u{200B}"] as $tag => $name) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag + 1, 'name' => $name]);
        }

        $this->assertSame([['value' => 'Hosté', 'count' => 2], ['value' => null, 'count' => 2]], $this->values('name')->json('data'));
        $this->assertSame([1, 2], $this->tags('filter[name][one_of][0]=Hosté'));
        $this->assertSame([1, 2], $this->tags('filter[name][one_of][0]='.rawurlencode("\u{00A0}Hosté\t")));
        $this->assertSame([3, 4], $this->tags('filter[name][not_one_of][0]=Hosté'));
    }

    public function test_the_counts_are_the_totals_of_the_listing_asked_by_each_value(): void
    {
        foreach ([[10, 'Klienti'], [20, 'Klienti'], [30, 'Kamery'], [40, null], [5, 'klienti'], [6, ' Kamery']] as [$tag, $name]) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag, 'name' => $name]);
        }

        foreach ((array) $this->values('name', 'filter[tag_802_1q][lt][0]=40')->json('data') as $value) {
            $this->assertIsArray($value);
            $this->assertIsString($value['value']);
            $this->assertSame($value['count'], $this->read('filter[tag_802_1q][lt][0]=40&filter[name][one_of][0]='.rawurlencode($value['value']))->json('meta.total'));
        }
    }

    /** Named without a value the filter asks nothing; its own picked values never narrow its values, whatever their shape. */
    public function test_a_filter_named_bare_or_with_a_bare_value_lists_as_ever(): void
    {
        foreach ([10, 20] as $tag) {
            Vlan::factory()->createOne(['tag_802_1q' => $tag]);
        }

        $this->assertSame(['10', '20'], $this->listed('tag_802_1q', 'filter[tag_802_1q]='));
        $this->assertSame(['10', '20'], $this->listed('tag_802_1q', 'filter[tag_802_1q][one_of]=10'));
        $this->read('filter[tag_802_1q][one_of]=10')->assertStatus(400);
    }

    /** The operations are every reader's, so a view saved with them holds where its values are not offered. */
    public function test_a_view_may_keep_values_picked_of_a_filter_that_offers_none(): void
    {
        $this->actingAs($this->reader)->postJson('/app/v1/table-views/vlans', ['name' => 'Vybrané', 'definition' => [
            'sort' => null,
            'search' => '',
            'filters' => [['name' => 'id', 'conditions' => [
                ['operation' => 'one_of', 'value' => '1'],
                ['operation' => 'one_of', 'value' => '2'],
            ]]],
            'columns' => null,
            'per_page' => null,
        ]])->assertCreated();
    }

    public function test_as_many_picked_values_as_a_view_keeps_are_taken(): void
    {
        $query = implode('&', array_map(static fn (int $at): string => "filter[tag_802_1q][one_of][{$at}]={$at}", range(0, Filter::MOST_PICKED - 1)));

        $this->read($query)->assertOk();
    }

    public function test_too_many_picked_values_are_refused(): void
    {
        $query = implode('&', array_map(static fn (int $at): string => "filter[tag_802_1q][one_of][{$at}]={$at}", range(0, Filter::MOST_PICKED)));

        $this->read($query)->assertStatus(400);
    }

    /** @return TestResponse<JsonResponse> */
    private function values(string $filter, string $query = '', ?User $reader = null): TestResponse
    {
        return $this->actingAs($reader ?? $this->reader)
            ->getJson("/app/v1/vlans/filters/{$filter}/values".($query === '' ? '' : '?'.$query));
    }

    /** @return list<string|null> */
    private function listed(string $filter, string $query = '', ?User $reader = null): array
    {
        $values = array_column((array) $this->values($filter, $query, $reader)->assertOk()->json('data'), 'value');

        return array_map(static fn (mixed $value): ?string => is_string($value) ? $value : null, $values);
    }

    /** @return TestResponse<JsonResponse> */
    private function read(string $query): TestResponse
    {
        return $this->actingAs($this->reader)->getJson('/app/v1/vlans?per_page=100&'.$query);
    }

    /** @return list<int> */
    private function tags(string $query): array
    {
        $tags = array_column((array) $this->read($query)->assertOk()->json('data'), 'tag_802_1q');

        return array_map(static fn (mixed $tag): int => is_int($tag) ? $tag : 0, $tags);
    }
}
