<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Step;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Verify\Measurement;
use App\Legacy\Verify\Verifier;
use App\Models\Operator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/** Legacy members become subjects, the first of them the operator and the others affiliated with it. */
class SplitMembersTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->scratchResolutions();
        $this->tables();
    }

    public function test_the_first_member_becomes_the_operator_and_the_others_its_affiliations(): void
    {
        $this->members([1, 2, 7]);
        $this->import();

        $operator = Operator::query()->sole();
        $this->assertSame([1, '2005-03-01'], [$operator->member_id, $operator->founded_on?->toDateString()]);
        $this->assertSame([1, 2, 7], DB::table('members')->orderBy('id')->pluck('id')->all());
        $this->assertEquals(
            [[2, 2, $operator->id, 'member', 15, '2010-01-02', '10.50'], [7, 7, $operator->id, 'member', 15, '2010-01-02', '10.50']],
            DB::table('affiliations')->orderBy('id')->get(['id', 'member_id', 'operator_id', 'kind', 'type', 'entrance_date', 'entrance_fee'])
                ->map(static fn (object $row): array => array_values(get_object_vars($row)))->all(),
        );
    }

    public function test_the_accounts_belong_to_the_operator_and_a_credit_account_to_the_affiliation(): void
    {
        $this->members([1, 2]);
        $this->legacyRows('accounts', [
            ['id' => 10, 'member_id' => 1, 'account_attribute_id' => 221101],
            ['id' => 11, 'member_id' => 2, 'account_attribute_id' => 221100],
            ['id' => 12, 'member_id' => 2, 'account_attribute_id' => 221103],
            ['id' => 13, 'member_id' => null, 'account_attribute_id' => 221100],
            ['id' => 14, 'member_id' => 1, 'account_attribute_id' => 221100],
        ]);
        $this->legacyRows('bank_accounts', [
            ['id' => 1, 'member_id' => 1, 'name' => 'Účet sdružení'],
            ['id' => 2, 'member_id' => 2, 'name' => 'Účet člena'],
            ['id' => 3, 'member_id' => null, 'name' => 'Neznámý účet'],
        ]);
        $this->legacyRows('sequences', [
            ['id' => 1, 'type' => 1, 'prefix' => 'C', 'name' => 'Členové'],
            ['id' => 2, 'type' => 3, 'prefix' => 'K', 'name' => 'Klíče'],
        ]);
        $this->import();

        $operator = Operator::query()->sole()->id;
        $this->assertSame([10 => null, 11 => 2, 12 => null, 13 => null, 14 => null], DB::table('accounts')->orderBy('id')->pluck('affiliation_id', 'id')->all());
        $this->assertSame([$operator], DB::table('accounts')->distinct()->pluck('operator_id')->all());
        $this->assertSame([1 => $operator, 2 => null, 3 => null], DB::table('bank_accounts')->orderBy('id')->pluck('operator_id', 'id')->all());
        $this->assertSame([1 => $operator, 2 => null], DB::table('sequences')->orderBy('id')->pluck('operator_id', 'id')->all());
    }

    public function test_the_fees_of_the_association_become_the_default_ones(): void
    {
        $this->members([1, 2]);
        $this->fees([[1, 1], [2, 2], [3, 1]]);
        $this->import();

        $this->assertSame([1, 3], DB::table('operator_default_fees')->orderBy('id')->pluck('id')->all());
        $this->assertSame([2 => 2], DB::table('members_fees')->pluck('affiliation_id', 'id')->all());
        $this->assertGreaterThan(3, DB::scalar("SELECT nextval(pg_get_serial_sequence('operator_default_fees', 'id'))"));
    }

    /** A fee of nobody must not turn into the fee everybody pays. */
    public function test_a_fee_of_a_member_who_is_not_there_blocks_and_never_becomes_a_default(): void
    {
        $this->members([1, 2]);
        $this->fees([[1, 0], [2, 99], [3, 2]]);

        $orphans = $this->finding('reference.orphan', 'members_fees', 'member_id');
        $this->assertSame(2, $orphans->count);

        $this->import(['reference.orphan' => ['members_fees', 'member_id', 'delete-rows']]);

        $this->assertSame([3], DB::table('members_fees')->pluck('id')->all());
        $this->assertSame(0, DB::table('operator_default_fees')->count());
    }

    /** The association is no member of itself, so nothing of a membership may hang on it. */
    public function test_an_interrupt_of_the_association_blocks(): void
    {
        $this->members([1, 2]);
        $this->fees([[1, 2]]);
        $this->legacyRows('membership_interrupts', [
            ['id' => 1, 'member_id' => 1, 'members_fee_id' => 1, 'end_after_interrupt_end' => 0],
            ['id' => 2, 'member_id' => 2, 'members_fee_id' => 1, 'end_after_interrupt_end' => 0],
        ]);

        $this->assertSame(1, $this->finding('reference.orphan', 'membership_interrupts', 'member_id')->count);
    }

    public function test_deleting_a_member_by_decision_deletes_the_affiliation_and_what_hangs_on_it(): void
    {
        $this->members([1, 2, 3]);
        $this->fees([[1, 2], [2, 3]]);
        DB::connection('legacy')->table('members')->where('id', 3)->update(['registration' => null]);

        $resolutions = ['value.required_null' => ['members', 'registration', 'delete-rows']];
        $this->assertSame(1, $this->finding('reference.cascade_delete', 'members_fees', 'member_id', $resolutions)->count);
        $this->import($resolutions);

        $this->assertSame([1, 2], DB::table('members')->orderBy('id')->pluck('id')->all());
        $this->assertSame([2], DB::table('affiliations')->pluck('id')->all());
        $this->assertSame([1], DB::table('members_fees')->pluck('id')->all());
    }

    public function test_without_the_association_nothing_is_converted(): void
    {
        $this->members([2]);

        $this->assertSame(0, $this->finding('operator.missing', 'members', 'id')->count);

        $this->expectException(ImportFailure::class);
        $this->import();
    }

    public function test_a_decision_that_deletes_the_association_is_refused_before_anything_is_written(): void
    {
        $this->members([1, 2]);
        DB::connection('legacy')->table('members')->where('id', 1)->update(['registration' => null]);

        try {
            $this->import(['value.required_null' => ['members', 'registration', 'delete-rows']]);
            $this->fail('The import went on without the association.');
        } catch (ImportFailure $failure) {
            $this->assertStringContainsString('maže člena 1', $failure->getMessage());
        }

        $this->assertSame(0, DB::table('members')->count());
    }

    public function test_a_column_of_a_split_table_is_reported_once_under_its_legacy_name(): void
    {
        $this->members([1, 2]);
        DB::connection('legacy')->table('members')->update(['leaving_date' => '0000-00-00']);

        $places = array_map(
            static fn (Finding $finding): string => $finding->place(),
            array_filter($this->report()->findings, static fn (Finding $finding): bool => $finding->code === 'value.zero_date'),
        );

        $this->assertSame(['members.leaving_date'], array_values($places));
    }

    public function test_the_operator_is_made_right_after_the_members(): void
    {
        $steps = array_map(static fn (Step $step): string => $step->key(), app(Importer::class)->plan()->steps);
        $operator = array_search('@operator', $steps, true);

        $this->assertSame('members', $steps[$operator - 1]);

        foreach (['accounts', 'affiliations', 'bank_accounts', 'fees', 'members_fees', 'operator_default_fees', 'sequences'] as $owned) {
            $this->assertGreaterThan($operator, array_search($owned, $steps, true), $owned);
        }
    }

    public function test_the_verification_adds_up_and_notices_a_member_without_an_affiliation(): void
    {
        $this->members([1, 2, 7]);
        $this->fees([[1, 1], [2, 2]]);
        $this->legacyRows('accounts', [['id' => 11, 'member_id' => 2, 'account_attribute_id' => 221100]]);
        $this->import();

        $this->assertSame([], $this->differences());

        DB::table('affiliations')->where('id', 7)->delete();
        DB::table('accounts')->update(['affiliation_id' => null]);

        $this->assertEqualsCanonicalizing(
            ['rows affiliations', 'ids affiliations', 'money affiliations.entrance_fee', 'operator members', 'operator accounts.affiliation_id'],
            $this->differences(),
        );
    }

    /** @return list<string> */
    private function differences(): array
    {
        $differing = array_filter(app(Verifier::class)->run([]), static fn (Measurement $measurement): bool => $measurement->measured() && ! $measurement->matches());

        return array_values(array_map(static fn (Measurement $measurement): string => "{$measurement->code} {$measurement->subject}", $differing));
    }

    /** @param  array<string, array{string, string, string}>  $decisions */
    private function import(array $decisions = []): void
    {
        app(Importer::class)->run($this->report($decisions), $this->resolutions($decisions));
    }

    /** @param  array<string, array{string, string, string}>  $decisions */
    private function report(array $decisions = []): Report
    {
        return app(Preflight::class)->run(app(SchemaMap::class), $this->resolutions($decisions));
    }

    /** @param  array<string, array{string, string, string}>  $decisions */
    private function finding(string $code, string $table, string $column, array $decisions = []): Finding
    {
        $found = array_values(array_filter(
            $this->report($decisions)->findings,
            static fn (Finding $finding): bool => [$finding->code, $finding->table, $finding->column] === [$code, $table, $column],
        ));
        $this->assertCount(1, $found);

        return $found[0];
    }

    /** @param  array<string, array{string, string, string}>  $decisions */
    private function resolutions(array $decisions): Resolutions
    {
        $path = sys_get_temp_dir().'/freenetis-split-'.bin2hex(random_bytes(6)).'.json';
        file_put_contents($path, json_encode(['resolutions' => array_map(
            static fn (string $code, array $decision): array => ['code' => $code, 'table' => $decision[0], 'column' => $decision[1], 'action' => $decision[2]],
            array_keys($decisions),
            $decisions,
        )], JSON_THROW_ON_ERROR));

        return Resolutions::fromFile($path);
    }

    /** @param  list<int>  $ids */
    private function members(array $ids): void
    {
        $this->legacyRows('countries', [['id' => 1, 'country_iso' => 'CZE', 'country_code' => '420', 'country_name' => 'Česko']]);
        $this->legacyRows('towns', [['id' => 1, 'town' => 'Slavičín', 'zip_code' => '76321']]);
        $this->legacyRows('address_points', [['id' => 1, 'country_id' => 1, 'town_id' => 1]]);
        $this->legacyRows('members', array_map(static fn (int $id): array => [
            'id' => $id,
            'name' => "Člen {$id}",
            'address_point_id' => 1,
            'type' => 15,
            'registration' => 1,
            'entrance_date' => $id === 1 ? '2005-03-01' : '2010-01-02',
            'entrance_fee' => $id === 1 ? 0 : 10.5,
        ], $ids));
    }

    /** @param  list<array{int, int}>  $fees  id and the member */
    private function fees(array $fees): void
    {
        $this->legacyRows('enum_type_names', [['id' => 6, 'type_name' => 'Fees types']]);
        $this->legacyRows('enum_types', [['id' => 35, 'type_id' => 6, 'value' => 'regular member fee']]);
        $this->legacyRows('fees', [['id' => 1, 'type_id' => 35, 'fee' => 100, 'readonly' => 0, 'from' => '2005-01-01', 'to' => '2033-01-01']]);
        $this->legacyRows('members_fees', array_map(
            static fn (array $fee): array => ['id' => $fee[0], 'member_id' => $fee[1], 'fee_id' => 1, 'activation_date' => '2010-01-01', 'comment' => ''],
            $fees,
        ));
    }

    private function tables(): void
    {
        $this->legacyTable('CREATE TABLE members (id int NOT NULL PRIMARY KEY, name varchar(100) NOT NULL, address_point_id int NOT NULL, type int NULL, registration tinyint(1) NULL, entrance_date date NULL, leaving_date date NULL, entrance_fee double NULL)');
        $this->legacyTable('CREATE TABLE countries (id int NOT NULL PRIMARY KEY, country_iso varchar(3) NOT NULL, country_code varchar(5) NOT NULL, country_name varchar(100) NOT NULL)');
        $this->legacyTable('CREATE TABLE towns (id int NOT NULL PRIMARY KEY, town varchar(100) NOT NULL, zip_code varchar(10) NOT NULL)');
        $this->legacyTable('CREATE TABLE address_points (id int NOT NULL PRIMARY KEY, country_id int NOT NULL, town_id int NOT NULL)');
        $this->legacyTable('CREATE TABLE accounts (id int NOT NULL PRIMARY KEY, member_id int NULL, account_attribute_id int NOT NULL)');
        $this->legacyTable('CREATE TABLE account_attributes (id int NOT NULL PRIMARY KEY, name varchar(100) NOT NULL)');
        $this->legacyRows('account_attributes', [['id' => 221100, 'name' => 'Kreditní'], ['id' => 221101, 'name' => 'Provozní'], ['id' => 221103, 'name' => 'Projektový']]);
        $this->legacyTable('CREATE TABLE bank_accounts (id int NOT NULL PRIMARY KEY, member_id int NULL, name varchar(100) NOT NULL)');
        $this->legacyTable('CREATE TABLE sequences (id int NOT NULL PRIMARY KEY, type int NOT NULL, prefix varchar(20) NOT NULL, name varchar(50) NOT NULL)');
        $this->legacyTable('CREATE TABLE enum_type_names (id int NOT NULL PRIMARY KEY, type_name varchar(100) NOT NULL)');
        $this->legacyTable('CREATE TABLE enum_types (id int NOT NULL PRIMARY KEY, type_id int NOT NULL, value varchar(100) NOT NULL)');
        $this->legacyTable('CREATE TABLE fees (id int NOT NULL PRIMARY KEY, type_id int NOT NULL, fee double NOT NULL, readonly tinyint(1) NOT NULL, `from` date NOT NULL, `to` date NOT NULL)');
        $this->legacyTable('CREATE TABLE members_fees (id int NOT NULL PRIMARY KEY, member_id int NULL, fee_id int NOT NULL, activation_date date NOT NULL, comment text NOT NULL)');
        $this->legacyTable('CREATE TABLE membership_interrupts (id int NOT NULL PRIMARY KEY, member_id int NOT NULL, members_fee_id int NULL, end_after_interrupt_end tinyint(1) NOT NULL)');
    }
}
