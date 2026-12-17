<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class MobileTest extends TestCase
{
    use AsksTables;
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_a_card_says_which_columns_make_it_up(): void
    {
        $card = Mobile::card(title: 'title', identifier: 'id')->badges('state', 'priority')->lines('member_name', 'create_date');

        $this->assertSame([
            'title' => 'title',
            'identifier' => 'id',
            'badges' => ['state', 'priority'],
            'lines' => ['member_name', 'create_date'],
        ], $card->toMeta());
        $this->assertSame(['title', 'id', 'state', 'priority', 'member_name', 'create_date'], $card->columns());
    }

    public function test_a_card_needs_only_a_title(): void
    {
        $card = Mobile::card('value');

        $this->assertSame(['title' => 'value', 'identifier' => null, 'badges' => [], 'lines' => []], $card->toMeta());
        $this->assertSame(['value'], $card->columns());
    }

    public function test_naming_the_badges_again_replaces_them(): void
    {
        $card = Mobile::card('title')->badges('state')->badges('priority')->lines('a')->lines('b', 'c');

        $this->assertSame(['priority'], $card->toMeta()['badges']);
        $this->assertSame(['b', 'c'], $card->toMeta()['lines']);
    }

    /** A table without a card sends null, and the frontend lists the first columns instead. */
    public function test_a_table_carries_its_card_or_nothing(): void
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable(), Column::text('title')];
        $table = TicketProbeTable::for($this->userWith());

        $this->assertNull($table->meta()['mobile']);

        TicketProbeTable::$card = Mobile::card(title: 'title', identifier: 'id');

        $this->assertSame(
            ['title' => 'title', 'identifier' => 'id', 'badges' => [], 'lines' => []],
            $table->meta()['mobile'],
        );
    }
}
