<?php

declare(strict_types=1);

namespace Tests\Unit\Tables;

use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\ViewCheck;
use Tests\TestCase;

/**
 * A saved view against what its listing declares today: what is gone is left out and named, the rest is kept.
 */
class ViewCheckTest extends TestCase
{
    public function test_a_view_the_listing_still_offers_whole_is_kept_whole(): void
    {
        $view = [
            'v' => 1,
            'sort' => '-name',
            'search' => 'nova',
            'filters' => [
                ['name' => 'state', 'conditions' => [['operation' => 'is', 'value' => '1,2']]],
                ['name' => 'name', 'conditions' => []],
            ],
            'columns' => ['shown' => ['town'], 'hidden' => []],
            'per_page' => 50,
        ];

        $this->assertSame(['definition' => $view, 'dropped' => []], $this->check()->prune($view));
    }

    public function test_what_the_listing_no_longer_offers_is_left_out_and_named(): void
    {
        $checked = $this->check()->prune([
            'sort' => 'town',
            'filters' => [
                ['name' => 'balance', 'conditions' => [['operation' => 'lt', 'value' => '0']]],
                ['name' => 'name', 'conditions' => [['operation' => 'contains', 'value' => 'a'], ['operation' => 'gt', 'value' => 'b']]],
            ],
            'columns' => ['shown' => ['id', 'gone'], 'hidden' => ['town']],
            'per_page' => 30,
        ]);

        $this->assertSame([
            'v' => 1,
            'sort' => null,
            'search' => null,
            'filters' => [['name' => 'name', 'conditions' => [['operation' => 'contains', 'value' => 'a']]]],
            'columns' => ['shown' => [], 'hidden' => ['town']],
            'per_page' => null,
        ], $checked['definition']);
        $this->assertSame(
            [['sort', 'town'], ['filter', 'balance'], ['condition', 'name'], ['column', 'id'], ['column', 'gone'], ['per_page', null]],
            array_map(static fn (array $one): array => [$one['kind'], $one['name']], $checked['dropped']),
        );
    }

    public function test_a_choice_keeps_the_options_still_offered(): void
    {
        $checked = $this->check()->prune(['filters' => [
            ['name' => 'state', 'conditions' => [['operation' => 'is', 'value' => '2,9']]],
        ]]);

        $this->assertSame([['name' => 'state', 'conditions' => [['operation' => 'is', 'value' => '2']]]], $checked['definition']['filters']);
        $this->assertSame('condition', $checked['dropped'][0]['kind']);
    }

    public function test_a_filter_left_with_no_condition_is_left_out_rather_than_turning_its_default_off(): void
    {
        $checked = $this->check()->prune(['filters' => [
            ['name' => 'state', 'conditions' => [['operation' => 'is', 'value' => '9']]],
        ]]);

        $this->assertSame([], $checked['definition']['filters']);
        $this->assertSame([['kind' => 'filter', 'name' => 'state']], array_map(
            static fn (array $one): array => ['kind' => $one['kind'], 'name' => $one['name']],
            $checked['dropped'],
        ));
    }

    public function test_a_search_is_left_out_of_a_listing_with_nothing_to_search(): void
    {
        $checked = new ViewCheck([Column::number('id')], [], [25], 'members')->prune(['search' => 'nova']);

        $this->assertNull($checked['definition']['search']);
        $this->assertSame('search', $checked['dropped'][0]['kind']);
    }

    public function test_a_column_both_shown_and_hidden_is_shown_and_a_sort_drops_one_sign_only(): void
    {
        $checked = $this->check()->prune(['sort' => '--name', 'columns' => ['shown' => ['town'], 'hidden' => ['town']]]);

        $this->assertSame(['shown' => ['town'], 'hidden' => []], $checked['definition']['columns']);
        $this->assertNull($checked['definition']['sort']);
        $this->assertSame('name', $checked['dropped'][0]['name']);
    }

    private function check(): ViewCheck
    {
        return new ViewCheck(
            [Column::number('id'), Column::text('name')->sortable()->searchable(), Column::text('town')->hideable()],
            [Filter::select('state')->options([1 => 'Aktivní', 2 => 'Bývalý']), Filter::text('name')],
            [25, 50],
            'members',
        );
    }
}
