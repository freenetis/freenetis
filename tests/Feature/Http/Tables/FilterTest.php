<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Models\Enums\TicketState;
use App\Models\IpAddress;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Http\Tables\Fixtures\AddressProbeTable;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * A filter is asked by conditions: an operation and a value, as often as the reader likes.
 */
class FilterTest extends TestCase
{
    use AsksTables;
    use RefreshDatabase;
    use UserWithPermissions;

    /** @param  list<string>  $operations */
    #[DataProvider('types')]
    public function test_a_filter_of_every_type_describes_itself(string $type, array $operations): void
    {
        $filter = Filter::{$type}('price');

        $this->assertInstanceOf(Filter::class, $filter);
        $this->assertSame(
            ['name' => 'price', 'label' => 'Cena', 'type' => $type, 'operations' => $operations],
            $filter->toMeta('Cena'),
        );
    }

    /** @return array<string, array{string, list<string>}> */
    public static function types(): array
    {
        $comparisons = ['eq', 'neq', 'lt', 'lte', 'gt', 'gte'];

        return [
            'text' => ['text', ['contains', 'is', 'one_of', 'not_one_of']], 'select' => ['select', ['is']], 'boolean' => ['boolean', ['is']],
            'number' => ['number', [...$comparisons, 'one_of', 'not_one_of']], 'date' => ['date', $comparisons], 'network' => ['network', ['in']],
            'empty' => ['empty', ['empty', 'not_empty']],
        ];
    }

    /** @return array<string, array{Filter}> */
    public static function unpickable(): array
    {
        return [
            'via' => [Filter::text('owner')->via(static fn (): null => null)],
            'part only' => [Filter::text('logins')->partOnly()],
            'select' => [Filter::select('state')],
            'date' => [Filter::date('day')],
        ];
    }

    #[DataProvider('unpickable')]
    public function test_only_a_text_or_a_number_of_its_own_column_offers_its_values(Filter $filter): void
    {
        $this->expectException(LogicException::class);

        $filter->offersValues()->operations();
    }

    public function test_what_a_filter_offers_shows_in_its_description(): void
    {
        $this->assertSame(
            ['name' => 'login', 'label' => 'Login', 'type' => 'text', 'operations' => ['is', 'is_not', 'one_of', 'not_one_of']],
            Filter::text('login')->exact()->negatable()->toMeta('Login'),
        );
        $this->assertSame(['one_of', 'not_one_of', 'contains', 'is'], Filter::text('login')->offersValues()->operations());
        $this->assertSame(['contains'], Filter::text('tags')->partOnly()->operations(), 'A column of several values in one has none to pick.');
        $this->assertSame(['contains', 'is'], Filter::text('owner')->via(static fn (): null => null)->operations(), 'Nor has a filter that asks something else.');
        $this->assertSame(
            ['contains', 'not_contains', 'is', 'is_not', 'one_of', 'not_one_of', 'empty', 'not_empty'],
            Filter::text('street')->negatable()->emptiable()->toMeta('Ulice')['operations'],
        );
        $this->assertSame(['in', 'not_in'], Filter::network('ip')->negatable()->toMeta('IP')['operations']);
        $this->assertSame(
            ['eq', 'neq', 'lt', 'lte', 'gt', 'gte', 'empty', 'not_empty'],
            Filter::date('leaving_date')->emptiable()->toMeta('Vystoupil')['operations'],
        );
        $this->assertSame(
            [
                'name' => 'priority', 'label' => 'Priorita', 'type' => 'select', 'operations' => ['is'],
                'options' => [['value' => 1, 'label' => 'Nízká'], ['value' => 2, 'label' => 'Střední']],
                'default' => [['operation' => 'is', 'value' => '2']],
            ],
            Filter::select('priority')->options([1 => 'Nízká', 2 => 'Střední'])->default('is', 2)->toMeta('Priorita'),
        );
        $this->assertSame(
            [['operation' => 'gte', 'value' => '2026-01-01'], ['operation' => 'lte', 'value' => '2026-12-31']],
            Filter::date('create_date')->default('gte', '2026-01-01')->default('lte', '2026-12-31')->toMeta('Vytvořeno')['default'],
        );
        $this->assertArrayNotHasKey('column', Filter::text('subject')->column('title')->toMeta('Předmět'));
    }

    public function test_a_text_filter_looks_for_a_part_whatever_the_case(): void
    {
        $this->tickets(['Výměna routeru' => [], 'Nejde internet' => [], 'ROUTER hoří' => []]);
        $table = $this->ticketsWith(Filter::text('title'));

        $this->assertSame(['Výměna routeru', 'ROUTER hoří'], $this->titles($table, ['title' => ['contains' => ['router']]]));
    }

    /** A comma separates values only for a select; in a text it is part of what the reader typed. */
    public function test_a_text_filter_keeps_a_comma_and_takes_wildcards_literally(): void
    {
        $this->tickets(['jedna, dvě' => [], 'jedna' => [], 'dvě' => [], '50% sleva' => [], '50 kusů' => [], 'true' => []]);
        $table = $this->ticketsWith(Filter::text('title'));

        $this->assertSame(['jedna, dvě'], $this->titles($table, ['title' => ['contains' => ['jedna, dvě']]]));
        $this->assertSame(['50% sleva'], $this->titles($table, ['title' => ['contains' => ['50%']]]));
        $this->assertSame(['50% sleva'], $this->titles($table, ['title' => ['is' => ['50% SLEVA']]]));
        $this->assertSame(['true'], $this->titles($table, ['title' => ['contains' => ['true']]]), 'The word true is a text like any other.');
    }

    public function test_the_same_filter_is_asked_as_often_as_the_reader_likes(): void
    {
        $this->tickets(['router doma' => [], 'router venku' => [], 'anténa doma' => [], 'router doma 2' => []]);
        $table = $this->ticketsWith(Filter::text('title')->negatable());

        $this->assertSame(
            ['router doma', 'router doma 2'],
            $this->titles($table, ['title' => ['contains' => ['router', 'doma']]]),
            'Conditions of one operation hold together.',
        );
        $this->assertSame(
            ['router doma'],
            $this->titles($table, ['title' => ['contains' => ['router', 'doma'], 'not_contains' => ['2']]]),
        );
        $this->assertSame(
            ['router doma'],
            $this->titles($table, ['title' => ['contains' => ['router', 'router', 'doma'], 'not_contains' => ['2', 'venku']]]),
        );
    }

    public function test_a_text_is_the_whole_value_whatever_the_case(): void
    {
        $this->tickets(['router' => [], 'router 2' => [], 'Router' => []]);
        $table = $this->ticketsWith(Filter::text('title')->negatable());

        $this->assertSame(['router', 'Router'], $this->titles($table, ['title' => ['is' => ['router']]]));
        $this->assertSame([], $this->titles($table, ['title' => ['is' => ['rout']]]));
        $this->assertSame(['router 2'], $this->titles($table, ['title' => ['is_not' => ['ROUTER']]]));
    }

    public function test_an_exact_text_filter_offers_no_search_for_a_part(): void
    {
        $this->tickets(['router' => [], 'router 2' => []]);
        $table = $this->ticketsWith(Filter::text('title')->exact());

        $this->assertSame(['router'], $this->titles($table, ['title' => ['is' => ['router']]]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => ['contains' => ['rout']]]]));
    }

    /** A row with nothing in the column does not contain the text either, so the negation keeps it. */
    public function test_a_negatable_text_filter_offers_the_negation_and_keeps_empty_rows(): void
    {
        $this->tickets(['router' => ['phone' => '777'], 'anténa' => ['phone' => '608'], 'kabel' => ['phone' => null]]);
        $table = $this->ticketsWith(Filter::text('phone')->negatable());

        $this->assertSame(['router'], $this->titles($table, ['phone' => ['contains' => ['77']]]));
        $this->assertSame(['anténa', 'kabel'], $this->titles($table, ['phone' => ['not_contains' => ['77']]]));
        $this->assertSame(['router', 'kabel'], $this->titles($table, ['phone' => ['is_not' => ['608']]]));
    }

    public function test_a_filter_takes_only_the_operations_it_offers(): void
    {
        $table = $this->ticketsWith(
            Filter::text('title'),
            Filter::select('state'),
            Filter::number('priority'),
            Filter::text('phone')->via(static fn (): null => null),
        );

        foreach ([
            ['title' => ['not_contains' => ['x']]],
            ['title' => ['empty' => ['1']]],
            ['title' => ['gte' => ['1']]],
            ['title' => ['nonsense' => ['x']]],
            ['title' => [0 => 'x']],
            ['state' => ['is_not' => ['1']]],
            ['priority' => ['contains' => ['1']]],
            ['priority' => ['empty' => ['1']]],
            ['phone' => ['not_contains' => ['x']]],
        ] as $filter) {
            $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => $filter]), (string) json_encode($filter));
        }
    }

    /** @param  array<string, mixed>  $filter */
    #[DataProvider('shapesNotRead')]
    public function test_an_address_of_another_shape_answers_400(array $filter): void
    {
        $table = $this->ticketsWith(Filter::text('title'), Filter::number('priority'), Filter::select('state'));

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => $filter]));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function shapesNotRead(): array
    {
        return [
            'a bare value, as the filters were once asked' => [['title' => 'router']],
            'a bare number' => [['priority' => '2']],
            'the word true, which the query builder reads as a boolean' => [['title' => 'true']],
            'a value under an operation that is no list' => [['title' => ['contains' => 'router']]],
            'a list inside a list' => [['title' => ['contains' => [['router']]]]],
            'an old bound' => [['priority_from' => ['gte' => ['1']]]],
            'an old negation' => [['state_not' => ['is' => ['1']]]],
        ];
    }

    public function test_a_filter_may_search_a_column_of_another_name(): void
    {
        $this->tickets(['router' => [], 'anténa' => []]);
        $table = $this->ticketsWith(Filter::text('subject')->column('title'));

        $this->assertSame(['router'], $this->titles($table, ['subject' => ['contains' => ['rout']]]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => ['contains' => ['rout']]]]));
    }

    public function test_a_select_filter_takes_one_value_or_several(): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New], 'planned' => ['state' => TicketState::Planned],
            'done' => ['state' => TicketState::Done],
        ]);
        $table = $this->ticketsWith(Filter::select('state')->options(TicketState::class)->negatable());

        $this->assertSame(['planned'], $this->titles($table, ['state' => ['is' => ['2']]]));
        $this->assertSame(['new', 'done'], $this->titles($table, ['state' => ['is' => ['1,4']]]));
        $this->assertSame(['new', 'planned'], $this->titles($table, ['state' => ['is_not' => ['4']]]));
        $this->assertSame(['planned'], $this->titles($table, ['state' => ['is_not' => ['1,4']]]));
        $this->assertSame(['planned'], $this->titles($table, ['state' => ['is_not' => ['1', '4']]]), 'Two conditions, both hold.');
        $this->assertSame([], $this->titles($table, ['state' => ['is' => ['1', '4']]]), 'A row has one state, never two.');
        $this->assertSame(['new'], $this->titles($table, ['state' => ['is' => ['1,4'], 'is_not' => ['4']]]));
    }

    /** @param  array<string, mixed>  $filter */
    #[DataProvider('selectionsNotOffered')]
    public function test_a_select_filter_takes_only_the_values_it_offers(array $filter): void
    {
        $this->tickets(['new' => ['state' => TicketState::New]]);
        $table = $this->ticketsWith(
            Filter::select('state')->options(TicketState::class)->negatable(),
            Filter::select('priority')->options([1 => 'low', 2 => 'medium']),
        );

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => $filter]));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function selectionsNotOffered(): array
    {
        return [
            'a word' => [['state' => ['is' => ['abc']]]],
            'a negated word' => [['state' => ['is_not' => ['abc']]]],
            'a number nothing offers' => [['state' => ['is' => ['99999999999999999999']]]],
            'one of several' => [['priority' => ['is' => ['1,2,x']]]],
            'the second of two conditions' => [['priority' => ['is' => ['1', 'x']]]],
        ];
    }

    /** Without options the filter cannot know its values, so it takes whole numbers and nothing the column could choke on. */
    public function test_a_select_filter_without_options_takes_whole_numbers_only(): void
    {
        $member = $this->userWith()->member_id;
        $this->tickets(['theirs' => ['member_id' => $member, 'priority' => 2], 'other' => ['member_id' => null, 'priority' => 3]]);
        $table = $this->ticketsWith(Filter::select('member_id')->negatable(), Filter::select('priority'));

        $this->assertSame(['theirs'], $this->titles($table, ['member_id' => ['is' => [(string) $member]]]));
        $this->assertSame(['theirs', 'other'], $this->titles($table, ['priority' => ['is' => ['2,3']]]));
        $this->assertSame([], $this->titles($table, ['priority' => ['is' => ['99999999999']]]), 'A number wider than the column matches nothing.');
        $this->assertSame(['theirs', 'other'], $this->titles($table, ['member_id' => ['is_not' => ['999999999999999999']]]));

        foreach (['abc', '1,x', '1.5', '1e3', '9999999999999999999', ' 1'] as $refused) {
            $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['priority' => ['is' => [$refused]]]]));
            $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['member_id' => ['is_not' => [$refused]]]]));
        }
    }

    public function test_a_select_filter_declared_as_text_takes_any_scalar(): void
    {
        $this->tickets(['wifi' => ['phone' => 'Jan'], 'cable' => ['phone' => 'Eva'], 'nobody' => ['phone' => null]]);
        $table = $this->ticketsWith(Filter::select('phone')->ofText()->negatable());

        $this->assertSame(['wifi'], $this->titles($table, ['phone' => ['is' => ['Jan']]]));
        $this->assertSame(['wifi', 'cable'], $this->titles($table, ['phone' => ['is' => ['Jan,Eva']]]));
        $this->assertSame(['cable', 'nobody'], $this->titles($table, ['phone' => ['is_not' => ['Jan']]]));
    }

    /** A row with no value is none of the values asked for, so the negation keeps it. */
    public function test_the_negation_of_a_select_keeps_rows_without_a_value(): void
    {
        $member = $this->userWith()->member_id;
        $this->tickets(['theirs' => ['member_id' => $member], 'nobody\'s' => ['member_id' => null]]);
        $table = $this->ticketsWith(Filter::select('member_id')->negatable());

        $this->assertSame(['theirs'], $this->titles($table, ['member_id' => ['is' => [(string) $member]]]));
        $this->assertSame(['nobody\'s'], $this->titles($table, ['member_id' => ['is_not' => [(string) $member]]]));
    }

    /** @param  list<string>  $expected */
    #[DataProvider('truths')]
    public function test_a_boolean_filter_is_or_is_not(string $value, array $expected): void
    {
        $this->address('10.0.0.1', dhcp: true);
        $this->address('10.0.0.2', dhcp: false);
        AddressProbeTable::$filters = static fn (): array => [Filter::boolean('dhcp')];

        $rows = $this->ask(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['dhcp' => ['is' => [$value]]]], 'ip_address');

        $this->assertSame($expected, $rows);
    }

    public function test_a_boolean_filter_takes_a_yes_or_a_no_only(): void
    {
        AddressProbeTable::$filters = static fn (): array => [Filter::boolean('dhcp')];
        $table = AddressProbeTable::for($this->userWith());

        foreach (['2', 'banana', 'yes', '-1'] as $refused) {
            $this->assertSame(400, $this->statusOf($table, IpAddress::query(), ['filter' => ['dhcp' => ['is' => [$refused]]]]));
        }
    }

    public function test_a_text_filter_of_several_values_in_one_searches_a_part_only(): void
    {
        $this->tickets(['novak, svoboda' => [], 'dvorak' => []]);
        $table = $this->ticketsWith(Filter::text('title')->partOnly()->negatable());

        $this->assertSame(['contains', 'not_contains'], Filter::text('title')->partOnly()->negatable()->toMeta('T')['operations']);
        $this->assertSame(['novak, svoboda'], $this->titles($table, ['title' => ['contains' => ['svoboda']]]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => ['is' => ['novak']]]]));
    }

    public function test_a_default_by_an_operation_the_filter_does_not_offer_is_a_mistake_of_the_table(): void
    {
        $table = $this->ticketsWith(Filter::select('state')->default('is_not', 1));

        $this->expectException(LogicException::class);
        $table->rows(Ticket::query(), Request::create('/app/v1/probe'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function truths(): array
    {
        return [
            'a one' => ['1', ['10.0.0.1']], 'true' => ['true', ['10.0.0.1']],
            'a zero' => ['0', ['10.0.0.2']], 'false' => ['false', ['10.0.0.2']],
        ];
    }

    public function test_a_number_filter_compares(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2], 'twelve' => ['priority' => 12]]);
        $table = $this->ticketsWith(Filter::number('priority'));

        $this->assertSame(['two'], $this->titles($table, ['priority' => ['eq' => ['2']]]));
        $this->assertSame(['one', 'twelve'], $this->titles($table, ['priority' => ['neq' => ['2']]]));
        $this->assertSame(['one'], $this->titles($table, ['priority' => ['lt' => ['2']]]));
        $this->assertSame(['one', 'two'], $this->titles($table, ['priority' => ['lte' => ['2']]]));
        $this->assertSame(['twelve'], $this->titles($table, ['priority' => ['gt' => ['2']]]));
        $this->assertSame(['two', 'twelve'], $this->titles($table, ['priority' => ['gte' => ['2']]]));
        $this->assertSame(['two'], $this->titles($table, ['priority' => ['gte' => ['2'], 'lte' => ['11']]]), 'Two conditions make a range.');
        $this->assertSame(['one'], $this->titles($table, ['priority' => ['neq' => ['2', '12']]]));
    }

    /** A row with nothing in the column is not that value either. */
    public function test_a_number_that_is_not_a_value_keeps_rows_without_one(): void
    {
        $member = $this->userWith()->member_id;
        $this->tickets(['theirs' => ['member_id' => $member], 'nobody\'s' => ['member_id' => null]]);
        $table = $this->ticketsWith(Filter::number('member_id'), Filter::date('create_date'));

        $this->assertSame(['nobody\'s'], $this->titles($table, ['member_id' => ['neq' => [(string) $member]]]));
        $this->assertSame(['theirs', 'nobody\'s'], $this->titles($table, ['create_date' => ['neq' => ['2020-01-01']]]));
        $this->assertSame([], $this->titles($table, ['create_date' => ['neq' => ['2025-06-01']]]));
    }

    /** A bound wider than the column is compared, not sent to the database as a number it cannot hold, and not clamped. */
    #[DataProvider('columnsOfWholeNumbers')]
    public function test_a_bound_outside_the_range_of_the_column_is_compared_as_it_stands(string $column): void
    {
        [$low, $high] = $column === 'member_id'
            ? [(int) $this->userWith()->member_id, (int) $this->userWith()->member_id]
            : [1, 3];
        $this->tickets(['low' => [$column => $low], 'high' => [$column => $high]]);
        $table = $this->ticketsWith(Filter::number($column));
        $ask = fn (string $operation, string $bound): array => $this->titles($table, [$column => [$operation => [$bound]]]);

        foreach (['2147483648', '99999999999', '9223372036854775808', str_repeat('9', 30)] as $wide) {
            $this->assertSame([], $ask('gte', $wide));
            $this->assertSame(['low', 'high'], $ask('lte', $wide));
            $this->assertSame(['low', 'high'], $ask('gte', '-'.$wide));
            $this->assertSame([], $ask('lte', '-'.$wide));
            $this->assertSame([], $ask('eq', $wide));
        }

        $this->assertLessThan($high, $low);
        $this->assertSame(['high'], $ask('gte', (string) $high));
        $this->assertSame(['low'], $ask('lte', (string) $low));
        $this->assertSame(['low', 'high'], $ask('lte', '2147483647'));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => [$column => ['gte' => [str_repeat('9', 31)]]]]));
    }

    /** @return array<string, array{string}> */
    public static function columnsOfWholeNumbers(): array
    {
        return ['an integer column' => ['priority'], 'a bigint column' => ['member_id']];
    }

    public function test_a_decimal_works_on_a_whole_number_column(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2], 'three' => ['priority' => 3]]);
        $table = $this->ticketsWith(Filter::number('priority'));

        $this->assertSame(['three'], $this->titles($table, ['priority' => ['gte' => ['2.5']]]));
        $this->assertSame(['one', 'two'], $this->titles($table, ['priority' => ['lte' => ['2,5']]]));
        $this->assertSame([], $this->titles($table, ['priority' => ['eq' => ['2,5']]]));
    }

    /** @param  array<string, array<string, list<string>>>  $filter */
    #[DataProvider('malformedValues')]
    public function test_a_value_that_cannot_be_read_answers_400(array $filter): void
    {
        $table = $this->ticketsWith(Filter::number('priority'), Filter::date('create_date'));

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => $filter]));
    }

    /** @return array<string, array{array<string, array<string, list<string>>>}> */
    public static function malformedValues(): array
    {
        return [
            'a number that is a word' => [['priority' => ['gte' => ['many']]]],
            'a number with a unit' => [['priority' => ['lte' => ['5 ks']]]],
            'an exact number that is a word' => [['priority' => ['eq' => ['two']]]],
            'the second of two numbers' => [['priority' => ['gte' => ['1', 'x']]]],
            'a date that is a word' => [['create_date' => ['gte' => ['yesterday']]]],
            'a date in the Czech order' => [['create_date' => ['lte' => ['31.1.2025']]]],
            'a date with a time' => [['create_date' => ['gte' => ['2025-01-01 10:00:00']]]],
            'a date that does not exist' => [['create_date' => ['eq' => ['2025-02-30']]]],
            'a date without its zeros' => [['create_date' => ['gte' => ['2025-1-5']]]],
            'a date of the year nought' => [['create_date' => ['gte' => ['0000-01-01']]]],
        ];
    }

    public function test_a_date_filter_compares_whole_days(): void
    {
        $this->tickets([
            'first' => ['create_date' => '2025-01-01 00:00:00'],
            'last moment' => ['create_date' => '2025-01-31 23:59:59'],
            'after' => ['create_date' => '2025-02-01 00:00:00'],
        ]);
        $table = $this->ticketsWith(Filter::date('create_date'));

        $this->assertSame(['last moment', 'after'], $this->titles($table, ['create_date' => ['gte' => ['2025-01-31']]]));
        $this->assertSame(['first', 'last moment'], $this->titles($table, ['create_date' => ['lte' => ['2025-01-31']]]));
        $this->assertSame(['after'], $this->titles($table, ['create_date' => ['gt' => ['2025-01-31']]]));
        $this->assertSame(['last moment'], $this->titles($table, ['create_date' => ['eq' => ['2025-01-31']]]));
        $this->assertSame(['first'], $this->titles($table, ['create_date' => ['gte' => ['2025-01-01'], 'lte' => ['2025-01-01']]]));
    }

    public function test_a_network_filter_finds_the_addresses_inside_a_network(): void
    {
        foreach (['10.0.0.1', '10.0.0.200', '10.0.1.1', '192.168.1.1'] as $address) {
            $this->address($address);
        }
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());
        $ask = fn (array $filter): array => $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => $filter]], 'ip_address');

        $this->assertSame(['10.0.0.1', '10.0.0.200'], $ask(['in' => ['10.0.0.0/24']]));
        $this->assertSame(['10.0.0.1', '10.0.0.200', '10.0.1.1'], $ask(['in' => ['10.0.0.0/8']]));
        $this->assertSame(['10.0.1.1'], $ask(['in' => ['10.0.1.1']]));
        $this->assertSame(['10.0.1.1', '192.168.1.1'], $ask(['not_in' => ['10.0.0.0/24']]));
        $this->assertSame(['10.0.1.1'], $ask(['in' => ['10.0.0.0/8'], 'not_in' => ['10.0.0.0/24']]));
    }

    /** An address that is missing lies in no network, so the negation keeps its row like any other negation does. */
    public function test_the_negation_of_a_network_keeps_rows_without_an_address(): void
    {
        $this->address('10.0.0.1');
        $this->address('192.168.1.1');
        $without = IpAddress::factory()->createOne(['ip_address' => null]);
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());

        $kept = $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => ['not_in' => ['10.0.0.0/24']]]], 'id');
        $found = $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => ['in' => ['10.0.0.0/24']]]], 'id');

        $this->assertCount(2, $kept);
        $this->assertContains($without->id, $kept);
        $this->assertCount(1, $found);
        $this->assertNotContains($without->id, $found);
    }

    public function test_a_network_filter_that_is_not_negatable_takes_no_negation(): void
    {
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')];

        $status = $this->statusOf(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['ip_address' => ['not_in' => ['10.0.0.0/24']]]]);

        $this->assertSame(400, $status);
    }

    /** What the reader typed goes to an `inet` comparison, which would fail the query over a typo. */
    #[DataProvider('malformedNetworks')]
    public function test_a_network_that_cannot_be_read_answers_400(string $network): void
    {
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());

        $this->assertSame(400, $this->statusOf($table, IpAddress::query(), ['filter' => ['ip_address' => ['in' => [$network]]]]));
        $this->assertSame(400, $this->statusOf($table, IpAddress::query(), ['filter' => ['ip_address' => ['not_in' => [$network]]]]));
    }

    /** @return array<string, array{string}> */
    public static function malformedNetworks(): array
    {
        return [
            'a word' => ['ten'],
            'a part of an address' => ['10.0.0'],
            'a prefix too long' => ['10.0.0.0/33'],
            'a prefix that is no number' => ['10.0.0.0/x'],
            'a mask written out' => ['10.0.0.0/255.255.255.0'],
        ];
    }

    public function test_a_network_filter_reads_the_sixth_version_too(): void
    {
        $this->address('2001:db8::1');
        $this->address('10.0.0.1');
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')];

        $rows = $this->ask(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['ip_address' => ['in' => ['2001:db8::/32']]]], 'ip_address');

        $this->assertSame(['2001:db8::1'], $rows);
    }

    public function test_a_filter_asks_whether_the_column_holds_anything(): void
    {
        $this->tickets(['with a phone' => ['phone' => '777'], 'without' => ['phone' => null], 'blank' => ['phone' => '']]);
        $table = $this->ticketsWith(Filter::empty('phone'), Filter::empty('priority'), Filter::text('title')->emptiable(), Filter::date('create_date')->emptiable());

        $this->assertSame(['without', 'blank'], $this->titles($table, ['phone' => ['empty' => ['1']]]));
        $this->assertSame(['with a phone'], $this->titles($table, ['phone' => ['not_empty' => ['1']]]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['phone' => ['contains' => ['777']]]]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['phone' => ['empty' => ['0']]]]), 'There is one way to ask for either.');
        $this->assertSame([], $this->titles($table, ['priority' => ['empty' => ['1']]]), 'A column that is no text is asked the same way.');
        $this->assertSame([], $this->titles($table, ['create_date' => ['empty' => ['1']]]));
        $this->assertSame(['blank'], $this->titles($table, ['title' => ['contains' => ['bla'], 'not_empty' => ['1']]]));
    }

    /** What a filter searches by need not be a column; it is told the operation and the values. */
    public function test_a_filter_may_search_by_its_own_rule(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2], 'three' => ['priority' => 3]]);
        $seen = [];
        $rule = static function (Builder $query, string $operation, array $values) use (&$seen): void {
            $seen[] = [$operation, $values];
            $query->whereIn('priority', $values, not: $operation === 'is_not');
        };
        $table = $this->ticketsWith(
            Filter::select('level')->options([1 => 'low', 2 => 'medium', 3 => 'high'])->negatable()->via($rule),
            Filter::boolean('flag')->via($rule),
        );

        $this->assertSame(['one', 'three'], $this->titles($table, ['level' => ['is' => ['1,3']]]));
        $this->assertSame(['two'], $this->titles($table, ['level' => ['is_not' => ['1,3']]]));
        $this->assertSame(['one'], $this->titles($table, ['flag' => ['is' => ['true']]]));
        $this->assertSame([['is', ['1', '3']], ['is_not', ['1', '3']], ['is', ['1']]], $seen);
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['flag' => ['is_not' => ['1']]]]));
    }

    /** A filter that searches by its own rule decides what empty means too; no column is asked. */
    public function test_a_filter_by_its_own_rule_is_handed_empty_and_not_empty(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2]]);
        $seen = [];
        $rule = static function (Builder $query, string $operation, array $values) use (&$seen): void {
            $seen[] = [$operation, $values];
            $query->where('priority', $operation === 'empty' ? '=' : '<>', 1);
        };
        $table = $this->ticketsWith(Filter::text('nowhere')->emptiable()->via($rule));

        $this->assertSame(['one'], $this->titles($table, ['nowhere' => ['empty' => ['1']]]));
        $this->assertSame(['two'], $this->titles($table, ['nowhere' => ['not_empty' => ['1']]]));
        $this->assertSame([['empty', ['1']], ['not_empty', ['1']]], $seen);
    }

    /** @param  array<string, mixed>  $address */
    #[DataProvider('filtersWithoutAValue')]
    public function test_a_filter_named_without_a_value_filters_nothing_and_drops_its_default(array $address): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New, 'create_date' => '2025-01-01 10:00:00', 'priority' => 1, 'phone' => '777'],
            'done' => ['state' => TicketState::Done, 'create_date' => '2025-03-01 10:00:00', 'priority' => 3, 'phone' => null],
        ]);
        $table = $this->ticketsWith(
            Filter::select('state')->options(TicketState::class)->negatable()->default('is', TicketState::New->value),
            Filter::date('create_date')->default('gte', '2025-02-01'),
            Filter::number('priority')->default('lte', 2),
            Filter::text('title')->negatable(),
            Filter::empty('phone'),
        );
        $none = ['state' => '', 'create_date' => '', 'priority' => ''];

        $this->assertSame([], $this->titles($table, null), 'The three defaults together leave no row.');
        $this->assertSame(['new', 'done'], $this->titles($table, [...$none, ...$address]));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function filtersWithoutAValue(): array
    {
        return [
            'only the defaults cleared' => [[]],
            'a filter with no value' => [['title' => '']],
            'a condition with no value' => [['title' => ['contains' => ['']], 'state' => ['is_not' => ['']]]],
            'an operation with no condition' => [['title' => ['contains' => []], 'phone' => ['empty' => ['']]]],
            'a value the middleware has turned into null' => [['state' => null, 'create_date' => ['gte' => [null]], 'priority' => null]],
        ];
    }

    public function test_clearing_one_default_leaves_the_others(): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New, 'create_date' => '2025-03-01 10:00:00'],
            'done' => ['state' => TicketState::Done, 'create_date' => '2025-03-01 10:00:00'],
            'old' => ['state' => TicketState::Done, 'create_date' => '2024-01-01 10:00:00'],
        ]);
        $table = $this->ticketsWith(
            Filter::select('state')->options(TicketState::class)->default('is', TicketState::New->value),
            Filter::date('create_date')->default('gte', '2025-01-01'),
        );

        $this->assertSame(['new'], $this->titles($table, null));
        $this->assertSame(['new', 'done'], $this->titles($table, ['state' => '']));
        $this->assertSame(['new'], $this->titles($table, ['create_date' => '']));
    }

    /** A default holds until the address names the filter, with any condition; what the address asks then replaces all of it. */
    public function test_a_default_holds_until_the_address_names_the_filter(): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New, 'create_date' => '2025-01-01 10:00:00'],
            'done' => ['state' => TicketState::Done, 'create_date' => '2025-03-01 10:00:00'],
        ]);
        $table = $this->ticketsWith(
            Filter::select('state')->default('is', TicketState::New->value),
            Filter::date('create_date')->default('gte', '2024-06-01')->default('lte', '2025-12-31'),
        );

        $this->assertSame(['new'], $this->titles($table, null));
        $this->assertSame(['done'], $this->titles($table, ['state' => ['is' => ['4']]]));
        $this->assertSame(['new', 'done'], $this->titles($table, ['state' => ['is' => ['1,4']]]));
        $this->assertSame([], $this->titles($table, ['create_date' => ['lte' => ['2024-12-31']]]));
        $this->assertSame([], $this->titles($table, ['state' => '', 'create_date' => ['gte' => ['2025-06-01']]]), 'The default end of the range is gone with the rest.');
    }

    public function test_a_default_of_two_conditions_holds_both(): void
    {
        $this->tickets([
            'old' => ['create_date' => '2024-01-01 10:00:00'],
            'recent' => ['create_date' => '2025-03-01 10:00:00'],
            'coming' => ['create_date' => '2026-03-01 10:00:00'],
        ]);
        $table = $this->ticketsWith(Filter::date('create_date')->default('gte', '2025-01-01')->default('lte', '2025-12-31'));

        $this->assertSame(['recent'], $this->titles($table, null));
        $this->assertSame(['old', 'recent', 'coming'], $this->titles($table, ['create_date' => ['gte' => ['2024-01-01']]]));
    }

    /** A filter behind a right is not declared for a reader without it, so it answers 400 as any unknown one. */
    public function test_a_filter_the_reader_may_not_have_is_not_declared_at_all(): void
    {
        $table = $this->ticketsWith(Filter::text('title'), Filter::text('name')->when(false));

        $this->assertSame(['title'], $this->namesOf($table->meta()['filters']));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['name' => ['contains' => ['Jan']]]]));
        $this->assertSame(200, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => ['contains' => ['x']]]]));
    }

    public function test_filters_narrow_the_listing_together(): void
    {
        $this->tickets([
            'router' => ['state' => TicketState::New, 'priority' => 1],
            'router 2' => ['state' => TicketState::Done, 'priority' => 3],
            'anténa' => ['state' => TicketState::New, 'priority' => 3],
        ]);
        $table = $this->ticketsWith(Filter::text('title'), Filter::select('state'), Filter::number('priority'));

        $rows = $this->titles($table, [
            'title' => ['contains' => ['router']], 'state' => ['is' => ['1,4']], 'priority' => ['gte' => ['2']],
        ]);

        $this->assertSame(['router 2'], $rows);
    }

    /**
     * @param  array<string, mixed>|null  $filter
     * @return list<mixed>
     */
    private function titles(TicketProbeTable $table, ?array $filter): array
    {
        return $this->ask($table, Ticket::query(), $filter === null ? [] : ['filter' => $filter], 'title');
    }

    private function ticketsWith(Filter ...$filters): TicketProbeTable
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable()];
        TicketProbeTable::$filters = static fn (): array => array_values($filters);

        return TicketProbeTable::for($this->userWith());
    }
}
