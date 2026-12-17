<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables;

use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Models\Enums\TicketState;
use App\Models\IpAddress;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Http\Tables\Fixtures\AddressProbeTable;
use Tests\Feature\Http\Tables\Fixtures\AsksTables;
use Tests\Feature\Http\Tables\Fixtures\TicketProbeTable;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * The type of a filter says how it searches; the reader picks no operator.
 */
class FilterTest extends TestCase
{
    use AsksTables;
    use RefreshDatabase;
    use UserWithPermissions;

    #[DataProvider('types')]
    public function test_a_filter_of_every_type_describes_itself(string $type): void
    {
        $filter = Filter::{$type}('price');

        $this->assertInstanceOf(Filter::class, $filter);
        $this->assertSame(['name' => 'price', 'label' => 'Cena', 'type' => $type], $filter->toMeta('Cena'));
    }

    /** @return array<string, array{string}> */
    public static function types(): array
    {
        return [
            'text' => ['text'], 'select' => ['select'], 'boolean' => ['boolean'], 'number' => ['number'],
            'date' => ['date'], 'network' => ['network'], 'empty' => ['empty'],
        ];
    }

    public function test_what_a_filter_offers_shows_in_its_description(): void
    {
        $this->assertSame(
            ['name' => 'login', 'label' => 'Login', 'type' => 'text', 'negatable' => true, 'match' => 'exact'],
            Filter::text('login')->exact()->negatable()->toMeta('Login'),
        );
        $this->assertSame(
            [
                'name' => 'priority', 'label' => 'Priorita', 'type' => 'select',
                'options' => [['value' => 1, 'label' => 'Nízká'], ['value' => 2, 'label' => 'Střední']],
                'default' => 2,
            ],
            Filter::select('priority')->options([1 => 'Nízká', 2 => 'Střední'])->default(2)->toMeta('Priorita'),
        );
        $this->assertSame(
            ['from' => '2026-01-01'],
            Filter::date('create_date')->default(['from' => '2026-01-01'])->toMeta('Vytvořeno')['default'],
        );
        $this->assertArrayNotHasKey('column', Filter::text('subject')->column('title')->toMeta('Předmět'));
    }

    public function test_a_text_filter_looks_for_a_part_whatever_the_case(): void
    {
        $this->tickets(['Výměna routeru' => [], 'Nejde internet' => [], 'ROUTER hoří' => []]);
        $table = $this->ticketsWith(Filter::text('title'));

        $this->assertSame(['Výměna routeru', 'ROUTER hoří'], $this->ask($table, Ticket::query(), ['filter' => ['title' => 'router']], 'title'));
        $this->assertSame(['Výměna routeru', 'Nejde internet', 'ROUTER hoří'], $this->ask($table, Ticket::query(), ['filter' => ['title' => '']], 'title'));
    }

    /** A comma separates values only for a select; in a text it is part of what the reader typed. */
    public function test_a_text_filter_keeps_a_comma_and_takes_wildcards_literally(): void
    {
        $this->tickets(['jedna, dvě' => [], 'jedna' => [], 'dvě' => [], '50% sleva' => [], '50 kusů' => []]);
        $table = $this->ticketsWith(Filter::text('title'));

        $this->assertSame(['jedna, dvě'], $this->ask($table, Ticket::query(), ['filter' => ['title' => 'jedna, dvě']], 'title'));
        $this->assertSame(['50% sleva'], $this->ask($table, Ticket::query(), ['filter' => ['title' => '50%']], 'title'));
    }

    public function test_an_exact_text_filter_matches_the_whole_value(): void
    {
        $this->tickets(['router' => [], 'router 2' => [], 'Router' => []]);
        $table = $this->ticketsWith(Filter::text('title')->exact());

        $this->assertSame(['router'], $this->ask($table, Ticket::query(), ['filter' => ['title' => 'router']], 'title'));
        $this->assertSame([], $this->ask($table, Ticket::query(), ['filter' => ['title' => 'rout']], 'title'));
    }

    /** A row with nothing in the column does not contain the text either, so the negation keeps it. */
    public function test_a_negatable_text_filter_offers_the_negation_and_keeps_empty_rows(): void
    {
        $this->tickets(['router' => ['phone' => '777'], 'anténa' => ['phone' => '608'], 'kabel' => ['phone' => null]]);
        $table = $this->ticketsWith(Filter::text('phone')->negatable());

        $this->assertSame(['router'], $this->ask($table, Ticket::query(), ['filter' => ['phone' => '77']], 'title'));
        $this->assertSame(['anténa', 'kabel'], $this->ask($table, Ticket::query(), ['filter' => ['phone_not' => '77']], 'title'));
    }

    public function test_a_filter_that_is_not_negatable_takes_no_negation(): void
    {
        $table = $this->ticketsWith(Filter::text('title'), Filter::select('state'));

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['title_not' => 'x']]));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['state_not' => '1']]));
    }

    public function test_a_filter_may_search_a_column_of_another_name(): void
    {
        $this->tickets(['router' => [], 'anténa' => []]);
        $table = $this->ticketsWith(Filter::text('subject')->column('title'));

        $this->assertSame(['router'], $this->ask($table, Ticket::query(), ['filter' => ['subject' => 'rout']], 'title'));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => 'rout']]));
    }

    public function test_a_select_filter_takes_one_value_or_several(): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New], 'planned' => ['state' => TicketState::Planned],
            'done' => ['state' => TicketState::Done],
        ]);
        $table = $this->ticketsWith(Filter::select('state')->options(TicketState::class)->negatable());

        $this->assertSame(['planned'], $this->ask($table, Ticket::query(), ['filter' => ['state' => '2']], 'title'));
        $this->assertSame(['new', 'done'], $this->ask($table, Ticket::query(), ['filter' => ['state' => '1,4']], 'title'));
        $this->assertSame(['new', 'planned'], $this->ask($table, Ticket::query(), ['filter' => ['state_not' => '4']], 'title'));
        $this->assertSame(['planned'], $this->ask($table, Ticket::query(), ['filter' => ['state_not' => '1,4']], 'title'));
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
            'a word' => [['state' => 'abc']],
            'a negated word' => [['state_not' => 'abc']],
            'a number nothing offers' => [['state' => '99999999999999999999']],
            'one of several' => [['priority' => '1,2,x']],
            'a value that is a list of lists' => [['state' => ['a' => ['b' => '1']]]],
        ];
    }

    /** Without options the filter cannot know its values, so it takes whole numbers and nothing the column could choke on. */
    public function test_a_select_filter_without_options_takes_whole_numbers_only(): void
    {
        $member = $this->userWith()->member_id;
        $this->tickets(['theirs' => ['member_id' => $member, 'priority' => 2], 'other' => ['member_id' => null, 'priority' => 3]]);
        $table = $this->ticketsWith(Filter::select('member_id')->negatable(), Filter::select('priority'));

        $this->assertSame(['theirs'], $this->ask($table, Ticket::query(), ['filter' => ['member_id' => (string) $member]], 'title'));
        $this->assertSame(['theirs', 'other'], $this->ask($table, Ticket::query(), ['filter' => ['priority' => '2,3']], 'title'));
        $this->assertSame([], $this->ask($table, Ticket::query(), ['filter' => ['priority' => '99999999999']], 'title'), 'A number wider than the column matches nothing.');
        $this->assertSame(['theirs', 'other'], $this->ask($table, Ticket::query(), ['filter' => ['member_id_not' => '999999999999999999']], 'title'));

        foreach (['abc', '1,x', '1.5', '1e3', '9999999999999999999', ' 1', ['a' => ['b' => '1']]] as $refused) {
            $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['priority' => $refused]]));
            $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['member_id_not' => $refused]]));
        }
    }

    public function test_a_select_filter_declared_as_text_takes_any_scalar(): void
    {
        $this->tickets(['wifi' => ['phone' => 'Jan'], 'cable' => ['phone' => 'Eva'], 'nobody' => ['phone' => null]]);
        $table = $this->ticketsWith(Filter::select('phone')->ofText()->negatable());

        $this->assertSame(['wifi'], $this->ask($table, Ticket::query(), ['filter' => ['phone' => 'Jan']], 'title'));
        $this->assertSame(['wifi', 'cable'], $this->ask($table, Ticket::query(), ['filter' => ['phone' => 'Jan,Eva']], 'title'));
        $this->assertSame(['cable', 'nobody'], $this->ask($table, Ticket::query(), ['filter' => ['phone_not' => 'Jan']], 'title'));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['phone' => ['a' => ['b' => '1']]]]));
    }

    /** A row with no value is none of the values asked for, so the negation keeps it. */
    public function test_the_negation_of_a_select_keeps_rows_without_a_value(): void
    {
        $member = $this->userWith()->member_id;
        $this->tickets(['theirs' => ['member_id' => $member], 'nobody\'s' => ['member_id' => null]]);
        $table = $this->ticketsWith(Filter::select('member_id')->negatable());

        $this->assertSame(['theirs'], $this->ask($table, Ticket::query(), ['filter' => ['member_id' => (string) $member]], 'title'));
        $this->assertSame(['nobody\'s'], $this->ask($table, Ticket::query(), ['filter' => ['member_id_not' => (string) $member]], 'title'));
    }

    /** @param  list<string>  $expected */
    #[DataProvider('truths')]
    public function test_a_boolean_filter_is_or_is_not(string $value, array $expected): void
    {
        $this->address('10.0.0.1', dhcp: true);
        $this->address('10.0.0.2', dhcp: false);
        AddressProbeTable::$filters = static fn (): array => [Filter::boolean('dhcp')];

        $rows = $this->ask(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['dhcp' => $value]], 'ip_address');

        $this->assertSame($expected, $rows);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function truths(): array
    {
        return [
            'a one' => ['1', ['10.0.0.1']], 'true' => ['true', ['10.0.0.1']],
            'a zero' => ['0', ['10.0.0.2']], 'false' => ['false', ['10.0.0.2']],
        ];
    }

    public function test_a_number_filter_is_a_range_with_both_bounds_included(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2], 'three' => ['priority' => 3]]);
        $table = $this->ticketsWith(Filter::number('priority'));

        $this->assertSame(['two', 'three'], $this->ask($table, Ticket::query(), ['filter' => ['priority_from' => '2']], 'title'));
        $this->assertSame(['one', 'two'], $this->ask($table, Ticket::query(), ['filter' => ['priority_to' => '2']], 'title'));
        $this->assertSame(
            ['two'],
            $this->ask($table, Ticket::query(), ['filter' => ['priority_from' => '2', 'priority_to' => '2']], 'title'),
        );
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
        $ask = fn (string $side, string $bound): array => $this->ask($table, Ticket::query(), ['filter' => [$column.'_'.$side => $bound]], 'title');

        foreach (['2147483648', '99999999999', '9223372036854775808', str_repeat('9', 30)] as $wide) {
            $this->assertSame([], $ask('from', $wide));
            $this->assertSame(['low', 'high'], $ask('to', $wide));
            $this->assertSame(['low', 'high'], $ask('from', '-'.$wide));
            $this->assertSame([], $ask('to', '-'.$wide));
        }

        $this->assertLessThan($high, $low);
        $this->assertSame(['high'], $ask('from', (string) $high));
        $this->assertSame(['low'], $ask('to', (string) $low));
        $this->assertSame(['low', 'high'], $ask('to', '2147483647'));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => [$column.'_from' => str_repeat('9', 31)]]));
    }

    /** @return array<string, array{string}> */
    public static function columnsOfWholeNumbers(): array
    {
        return ['an integer column' => ['priority'], 'a bigint column' => ['member_id']];
    }

    public function test_a_decimal_bound_works_on_a_whole_number_column(): void
    {
        $this->tickets(['one' => ['priority' => 1], 'two' => ['priority' => 2], 'three' => ['priority' => 3]]);
        $table = $this->ticketsWith(Filter::number('priority'));

        $this->assertSame(['three'], $this->ask($table, Ticket::query(), ['filter' => ['priority_from' => '2.5']], 'title'));
        $this->assertSame(['one', 'two'], $this->ask($table, Ticket::query(), ['filter' => ['priority_to' => '2,5']], 'title'));
    }

    /** @param  array<string, string>  $filter */
    #[DataProvider('malformedBounds')]
    public function test_a_bound_that_cannot_be_read_answers_400(array $filter): void
    {
        $table = $this->ticketsWith(Filter::number('priority'), Filter::date('create_date'));

        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => $filter]));
    }

    /** @return array<string, array{array<string, string>}> */
    public static function malformedBounds(): array
    {
        return [
            'a number that is a word' => [['priority_from' => 'many']],
            'a number with a unit' => [['priority_to' => '5 ks']],
            'a number asked without a bound' => [['priority' => '2']],
            'a date that is a word' => [['create_date_from' => 'yesterday']],
            'a date in the Czech order' => [['create_date_to' => '31.1.2025']],
            'a date with a time' => [['create_date_from' => '2025-01-01 10:00:00']],
            'a date that does not exist' => [['create_date_from' => '2025-02-30']],
            'a date without its zeros' => [['create_date_from' => '2025-1-5']],
            'a date asked without a bound' => [['create_date' => '2025-01-01']],
        ];
    }

    public function test_a_date_filter_is_a_range_of_whole_days(): void
    {
        $this->tickets([
            'first' => ['create_date' => '2025-01-01 00:00:00'],
            'last moment' => ['create_date' => '2025-01-31 23:59:59'],
            'after' => ['create_date' => '2025-02-01 00:00:00'],
        ]);
        $table = $this->ticketsWith(Filter::date('create_date'));

        $this->assertSame(['last moment', 'after'], $this->ask($table, Ticket::query(), ['filter' => ['create_date_from' => '2025-01-31']], 'title'));
        $this->assertSame(['first', 'last moment'], $this->ask($table, Ticket::query(), ['filter' => ['create_date_to' => '2025-01-31']], 'title'));
        $this->assertSame(
            ['first'],
            $this->ask($table, Ticket::query(), ['filter' => ['create_date_from' => '2025-01-01', 'create_date_to' => '2025-01-01']], 'title'),
        );
    }

    public function test_a_network_filter_finds_the_addresses_inside_a_network(): void
    {
        foreach (['10.0.0.1', '10.0.0.200', '10.0.1.1', '192.168.1.1'] as $address) {
            $this->address($address);
        }
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());

        $this->assertSame(['10.0.0.1', '10.0.0.200'], $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => '10.0.0.0/24']], 'ip_address'));
        $this->assertSame(['10.0.0.1', '10.0.0.200', '10.0.1.1'], $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => '10.0.0.0/8']], 'ip_address'));
        $this->assertSame(['10.0.1.1'], $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => '10.0.1.1']], 'ip_address'));
        $this->assertSame(['10.0.1.1', '192.168.1.1'], $this->ask($table, IpAddress::query(), ['filter' => ['ip_address_not' => '10.0.0.0/24']], 'ip_address'));
    }

    /** An address that is missing lies in no network, so the negation keeps its row like any other negation does. */
    public function test_the_negation_of_a_network_keeps_rows_without_an_address(): void
    {
        $this->address('10.0.0.1');
        $this->address('192.168.1.1');
        $without = IpAddress::factory()->createOne(['ip_address' => null]);
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());

        $kept = $this->ask($table, IpAddress::query(), ['filter' => ['ip_address_not' => '10.0.0.0/24']], 'id');
        $found = $this->ask($table, IpAddress::query(), ['filter' => ['ip_address' => '10.0.0.0/24']], 'id');

        $this->assertCount(2, $kept);
        $this->assertContains($without->id, $kept);
        $this->assertCount(1, $found);
        $this->assertNotContains($without->id, $found);
    }

    public function test_a_network_filter_that_is_not_negatable_takes_no_negation(): void
    {
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')];

        $status = $this->statusOf(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['ip_address_not' => '10.0.0.0/24']]);

        $this->assertSame(400, $status);
    }

    /** What the reader typed goes to an `inet` comparison, which would fail the query over a typo. */
    #[DataProvider('malformedNetworks')]
    public function test_a_network_that_cannot_be_read_answers_400(string $network): void
    {
        AddressProbeTable::$filters = static fn (): array => [Filter::network('ip_address')->negatable()];
        $table = AddressProbeTable::for($this->userWith());

        $this->assertSame(400, $this->statusOf($table, IpAddress::query(), ['filter' => ['ip_address' => $network]]));
        $this->assertSame(400, $this->statusOf($table, IpAddress::query(), ['filter' => ['ip_address_not' => $network]]));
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

        $rows = $this->ask(AddressProbeTable::for($this->userWith()), IpAddress::query(), ['filter' => ['ip_address' => '2001:db8::/32']], 'ip_address');

        $this->assertSame(['2001:db8::1'], $rows);
    }

    public function test_an_empty_filter_is_or_is_not_empty(): void
    {
        $this->tickets(['with a phone' => ['phone' => '777'], 'without' => ['phone' => null], 'blank' => ['phone' => '']]);
        $table = $this->ticketsWith(Filter::empty('phone'), Filter::empty('priority'));

        $this->assertSame(['without', 'blank'], $this->ask($table, Ticket::query(), ['filter' => ['phone_empty' => '1']], 'title'));
        $this->assertSame(['with a phone'], $this->ask($table, Ticket::query(), ['filter' => ['phone_empty' => '0']], 'title'));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['phone' => '777']]));
        $this->assertSame(200, $this->statusOf($table, Ticket::query(), ['filter' => ['priority_empty' => '1']]), 'A column that is no text is asked the same way.');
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
            Filter::select('state')->options(TicketState::class)->negatable()->default(TicketState::New->value),
            Filter::date('create_date')->default(['from' => '2025-02-01']),
            Filter::number('priority')->default(['to' => 2]),
            Filter::text('title')->negatable(),
            Filter::empty('phone'),
        );
        $none = ['state' => '', 'create_date_from' => '', 'priority_to' => ''];

        $this->assertSame([], $this->ask($table, Ticket::query(), [], 'title'), 'The three defaults together leave no row.');
        $this->assertSame(['new', 'done'], $this->ask($table, Ticket::query(), ['filter' => [...$none, ...$address]], 'title'));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function filtersWithoutAValue(): array
    {
        return [
            'only the defaults cleared' => [[]],
            'a cleared value' => [['title' => '']],
            'a cleared negation' => [['state_not' => '', 'title_not' => '']],
            'a cleared bound without a default' => [['create_date_to' => '', 'priority_from' => '']],
            'a cleared emptiness' => [['phone_empty' => '']],
            'a value the middleware has turned into null' => [['state' => null, 'create_date_from' => null, 'priority_to' => null]],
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
            Filter::select('state')->options(TicketState::class)->default(TicketState::New->value),
            Filter::date('create_date')->default(['from' => '2025-01-01']),
        );

        $this->assertSame(['new'], $this->ask($table, Ticket::query(), [], 'title'));
        $this->assertSame(['new', 'done'], $this->ask($table, Ticket::query(), ['filter' => ['state' => '']], 'title'));
        $this->assertSame(['new'], $this->ask($table, Ticket::query(), ['filter' => ['create_date_from' => '']], 'title'));
    }

    /** A default holds until the address names the filter, with any value. */
    public function test_a_default_holds_until_the_address_names_the_filter(): void
    {
        $this->tickets([
            'new' => ['state' => TicketState::New, 'create_date' => '2025-01-01 10:00:00'],
            'done' => ['state' => TicketState::Done, 'create_date' => '2025-03-01 10:00:00'],
        ]);
        $table = $this->ticketsWith(
            Filter::select('state')->default(TicketState::New->value),
            Filter::date('create_date')->default(['to' => '2025-12-31']),
        );

        $this->assertSame(['new'], $this->ask($table, Ticket::query(), [], 'title'));
        $this->assertSame(['done'], $this->ask($table, Ticket::query(), ['filter' => ['state' => '4']], 'title'));
        $this->assertSame(['new', 'done'], $this->ask($table, Ticket::query(), ['filter' => ['state' => '1,4']], 'title'));
        $this->assertSame([], $this->ask($table, Ticket::query(), ['filter' => ['create_date_to' => '2024-12-31']], 'title'));
    }

    public function test_the_default_of_a_range_sets_the_bound_it_names(): void
    {
        $this->tickets([
            'old' => ['create_date' => '2024-01-01 10:00:00'],
            'recent' => ['create_date' => '2025-03-01 10:00:00'],
        ]);
        $table = $this->ticketsWith(Filter::date('create_date')->default(['from' => '2025-01-01']));

        $this->assertSame(['recent'], $this->ask($table, Ticket::query(), [], 'title'));
        $this->assertSame(['old', 'recent'], $this->ask($table, Ticket::query(), ['filter' => ['create_date_from' => '2024-01-01']], 'title'));
    }

    /** A filter behind a right is not declared for a reader without it, so it answers 400 as any unknown one. */
    public function test_a_filter_the_reader_may_not_have_is_not_declared_at_all(): void
    {
        $table = $this->ticketsWith(Filter::text('title'), Filter::text('name')->when(false));

        $this->assertSame(['title'], $this->namesOf($table->meta()['filters']));
        $this->assertSame(400, $this->statusOf($table, Ticket::query(), ['filter' => ['name' => 'Jan']]));
        $this->assertSame(200, $this->statusOf($table, Ticket::query(), ['filter' => ['title' => 'x']]));
    }

    public function test_filters_narrow_the_listing_together(): void
    {
        $this->tickets([
            'router' => ['state' => TicketState::New, 'priority' => 1],
            'router 2' => ['state' => TicketState::Done, 'priority' => 3],
            'anténa' => ['state' => TicketState::New, 'priority' => 3],
        ]);
        $table = $this->ticketsWith(Filter::text('title'), Filter::select('state'), Filter::number('priority'));

        $rows = $this->ask(
            $table,
            Ticket::query(),
            ['filter' => ['title' => 'router', 'state' => '1,4', 'priority_from' => '2']],
            'title',
        );

        $this->assertSame(['router 2'], $rows);
    }

    private function ticketsWith(Filter ...$filters): TicketProbeTable
    {
        TicketProbeTable::$columns = static fn (): array => [Column::number('id')->sortable()];
        TicketProbeTable::$filters = static fn (): array => array_values($filters);

        return TicketProbeTable::for($this->userWith());
    }
}
