<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Preflight: what of the legacy database will not pass in Postgres.
 *
 * Checks run on a pair of `probe_*` tables the test builds in the target
 * (inside its transaction) and in the legacy database, to set exactly the
 * nullability, reference or uniqueness in question.
 */
class PreflightTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->scratchResolutions();
    }

    #[TestWith(['1.2.0~alpha35'])]
    #[TestWith(['1.2.0'])]
    public function test_the_locked_version_and_its_release_are_converted(string $version): void
    {
        $this->legacyVersion($version);

        $this->assertNotContains('schema.version', array_map(static fn (Finding $f): string => $f->code, $this->preflight()->findings));
    }

    #[TestWith(['1.1.15'])]
    #[TestWith(['1.2.0~alpha9'])]
    #[TestWith(['1.2.0~alpha32'])]
    #[TestWith(['1.2.0~alpha34'])]
    public function test_an_older_version_blocks_and_says_how_to_upgrade_it(string $version): void
    {
        $this->legacyVersion($version);

        $finding = $this->only('schema.version');

        $this->assertSame(Severity::Blocker, $finding->severity);
        $this->assertStringContainsString("ve verzi {$version}, převod umí jen 1.2.0~alpha35 a 1.2.0.", $finding->message);
        $this->assertStringContainsString('tag 1.2.0_alpha35', $finding->message);
    }

    #[TestWith(['1.2.0~alpha36'])]
    #[TestWith(['1.2.1'])]
    #[TestWith(['nesmysl'])]
    #[TestWith([null])]
    public function test_a_newer_or_unknown_version_blocks_without_advice_to_upgrade(?string $version): void
    {
        $this->legacyVersion($version);

        $finding = $this->only('schema.version');

        $this->assertSame(Severity::Blocker, $finding->severity);
        $this->assertStringContainsString('ve verzi '.($version ?? 'neznámé'), $finding->message);
        $this->assertStringNotContainsString('Dotáhni', $finding->message);
    }

    public function test_a_zero_date_becomes_null_where_the_target_allows_it(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->date('since')->nullable();
        });
        $this->legacyTable("CREATE TABLE probe (id int NOT NULL PRIMARY KEY, since date NOT NULL DEFAULT '0000-00-00')");
        $this->legacyRows('probe', [['id' => 7, 'since' => '0000-00-00'], ['id' => 8, 'since' => '2026-01-01']]);

        $finding = $this->only('value.zero_date');

        $this->assertSame(Severity::Info, $finding->severity);
        $this->assertSame(1, $finding->count);
        $this->assertSame([7], $finding->sample);
    }

    public function test_a_zero_date_blocks_where_the_target_requires_a_date(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->date('since');
        });
        $this->legacyTable("CREATE TABLE probe (id int NOT NULL PRIMARY KEY, since date NOT NULL DEFAULT '0000-00-00')");
        $this->legacyRows('probe', [['id' => 1, 'since' => '0000-00-00']]);

        $this->assertSame(Severity::Blocker, $this->only('value.zero_date')->severity);
    }

    public function test_a_null_where_the_target_requires_a_value_blocks_until_someone_decides(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('type');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, type int NULL)');
        $this->legacyRows('probe', [['id' => 3, 'type' => null]]);

        $this->assertTrue($this->only('value.required_null')->isOpenBlocker());

        $decided = $this->preflight(Resolutions::fromFile($this->resolutionsFile([
            ['code' => 'value.required_null', 'table' => 'probe', 'column' => 'type', 'action' => 'set-value', 'value' => 0],
        ])));

        $this->assertTrue($decided->canConvert());
    }

    public function test_a_reference_to_a_missing_record_blocks_and_names_the_missing_ids(): void
    {
        $this->probeParentAndChild();
        $this->legacyRows('probe_parent', [['id' => 1]]);
        $this->legacyRows('probe_child', [
            ['id' => 1, 'parent_id' => 1],
            ['id' => 2, 'parent_id' => 404],
            ['id' => 3, 'parent_id' => 404],
            ['id' => 4, 'parent_id' => 0],
            ['id' => 5, 'parent_id' => null],
        ]);

        $orphan = $this->only('reference.orphan');
        $this->assertSame(2, $orphan->count);
        $this->assertSame([404], $orphan->sample);

        $zero = $this->only('reference.zero_as_null');
        $this->assertSame(Severity::Info, $zero->severity);
        $this->assertSame(1, $zero->count);
    }

    public function test_rows_deleted_by_a_decision_take_their_children_along_as_the_target_schema_says(): void
    {
        $this->probeParentAndChild();
        Schema::create('probe_cascade', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('child_id')->constrained('probe_child')->cascadeOnDelete();
        });
        Schema::create('probe_nulled', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('child_id')->nullable()->constrained('probe_child')->nullOnDelete();
        });
        Schema::create('probe_kept', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('child_id')->constrained('probe_child');
        });
        foreach (['probe_cascade', 'probe_nulled', 'probe_kept'] as $table) {
            $this->legacyTable("CREATE TABLE {$table} (id int NOT NULL PRIMARY KEY, child_id int NULL)");
            $this->legacyRows($table, [['id' => 1, 'child_id' => 5], ['id' => 2, 'child_id' => 6]]);
        }
        $this->legacyRows('probe_parent', [['id' => 1]]);
        $this->legacyRows('probe_child', [['id' => 5, 'parent_id' => 99], ['id' => 6, 'parent_id' => 1]]);

        $deleteOrphans = ['code' => 'reference.orphan', 'table' => 'probe_child', 'column' => 'parent_id', 'action' => 'delete-rows'];
        $report = $this->preflight(Resolutions::fromFile($this->resolutionsFile([$deleteOrphans])));
        $cascades = array_values(array_filter($report->findings, static fn (Finding $f): bool => $f->isCascade()));

        $this->assertSame(
            [['reference.cascade_delete', 'probe_cascade.child_id', 1, [1]], ['reference.cascade', 'probe_kept.child_id', 1, [1]], ['reference.cascade_null', 'probe_nulled.child_id', 1, [1]]],
            array_map(static fn (Finding $f): array => [$f->code, $f->place(), $f->count, $f->sample], $cascades),
        );
        $this->assertSame(['probe_kept.child_id'], array_map(static fn (Finding $f): string => $f->place(), $report->openBlockers()));

        $decided = $this->preflight(Resolutions::fromFile($this->resolutionsFile([
            $deleteOrphans,
            ['code' => 'reference.cascade', 'table' => 'probe_kept', 'column' => 'child_id', 'action' => 'delete-rows'],
        ])));

        $this->assertTrue($decided->canConvert());
    }

    public function test_duplicates_count_the_way_postgres_will_compare(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->citext('login')->nullable()->unique();
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, login varchar(50) NULL)');
        $this->legacyRows('probe', [
            ['id' => 1, 'login' => 'novak'],
            ['id' => 2, 'login' => 'Novak'],
            ['id' => 3, 'login' => 'novák'],
            ['id' => 4, 'login' => null],
            ['id' => 5, 'login' => null],
        ]);

        $duplicate = $this->only('unique.duplicate');

        $this->assertSame(2, $duplicate->count);
        $this->assertSame([1], $duplicate->sample, 'Ukázka nese id, ne hodnotu — login je osobní údaj.');
    }

    public function test_a_value_unique_in_its_tenant_is_a_duplicate_in_the_legacy_table(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('address');
            $table->unsignedBigInteger('tenant_id');
            $table->unique(['tenant_id', 'address']);
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, address varchar(50) NOT NULL)');
        $this->legacyRows('probe', [
            ['id' => 1, 'address' => '10.0.0.1'],
            ['id' => 2, 'address' => '10.0.0.1'],
            ['id' => 3, 'address' => '10.0.0.2'],
        ]);

        $duplicate = $this->only('unique.duplicate');

        $this->assertSame('address', $duplicate->column);
        $this->assertSame(2, $duplicate->count);
    }

    public function test_a_table_the_target_has_no_place_for_is_listed_not_skipped_quietly(): void
    {
        $this->legacyTable('CREATE TABLE iptv (id int NOT NULL)');
        $this->legacyRows('iptv', [['id' => 1], ['id' => 2]]);

        $finding = $this->only('table.left_behind');

        $this->assertSame('iptv', $finding->table);
        $this->assertSame(2, $finding->count);
    }

    public function test_settings_are_not_reported_as_a_dropped_module(): void
    {
        $finding = $this->only('table.converted_elsewhere');

        $this->assertSame('config', $finding->table);
    }

    public function test_old_sessions_are_not_taken_for_the_framework_table_of_the_same_name(): void
    {
        $this->legacyTable('CREATE TABLE sessions (session_id varchar(127) NOT NULL PRIMARY KEY, data text)');
        $this->legacyRows('sessions', [['session_id' => 'abc', 'data' => '']]);

        $this->assertNotContains('sessions', app(SchemaMap::class)->convertedTables());
        $this->assertSame('sessions', $this->only('table.framework')->table);
    }

    public function test_a_decision_the_conversion_cannot_carry_out_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Resolutions::fromFile($this->resolutionsFile([
            ['code' => 'reference.orphan', 'table' => 'probe', 'column' => 'x', 'action' => 'ignore'],
        ]));
    }

    public function test_the_command_fails_while_a_blocker_is_open_and_saves_the_report(): void
    {
        DB::connection('legacy')->table('config')->update(['value' => '1.0.0']);
        $json = tempnam(sys_get_temp_dir(), 'preflight');

        $this->command(['--json' => $json])->assertFailed();

        $report = json_decode((string) file_get_contents((string) $json), true);
        $this->assertIsArray($report);
        $this->assertFalse($report['can_convert']);
    }

    /**
     * One failed check must not bring down the whole run: over the production
     * copy preflight takes two minutes and would end in a stack trace without
     * a single finding, say on a column in an unexpected character set.
     */
    public function test_a_check_that_fails_is_reported_as_a_blocker_and_the_rest_runs(): void
    {
        $this->pairedProbe();

        $exploding = new class implements Check
        {
            public function findings(SchemaMap $map): iterable
            {
                throw new RuntimeException('tahle kontrola neumí utf16');
            }
        };

        $report = new Preflight([$exploding, new SchemaVersionCheck])->run(app(SchemaMap::class), Resolutions::none());

        $failed = array_values(array_filter($report->findings, static fn (Finding $f): bool => $f->code === 'check.failed'));

        $this->assertCount(1, $failed);
        $this->assertSame(Severity::Blocker, $failed[0]->severity);
        $this->assertStringNotContainsString('utf16', $failed[0]->message);
        $this->assertFalse($report->canConvert());
    }

    public function test_the_command_succeeds_when_nothing_blocks(): void
    {
        $this->pairedProbe();

        $this->command()->assertSuccessful();
    }

    public function test_a_target_without_the_new_schema_blocks(): void
    {
        $this->legacyTable('CREATE TABLE only_in_the_old_version (id int NOT NULL PRIMARY KEY)');

        $this->command()->assertFailed();
    }

    private function legacyVersion(?string $version): void
    {
        $config = DB::connection('legacy')->table('config');
        $version === null ? $config->delete() : $config->update(['value' => $version]);
    }

    /** @param  array<string, mixed>  $arguments */
    private function command(array $arguments = []): PendingCommand
    {
        $pending = $this->artisan('freenetis:legacy:preflight', $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    /** A table present in both databases; without one there is nothing to pair and preflight blocks. */
    private function pairedProbe(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
    }

    private function probeParentAndChild(): void
    {
        Schema::create('probe_parent', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        Schema::create('probe_child', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('parent_id')->nullable()->constrained('probe_parent');
        });
        $this->legacyTable('CREATE TABLE probe_parent (id int NOT NULL PRIMARY KEY)');
        $this->legacyTable('CREATE TABLE probe_child (id int NOT NULL PRIMARY KEY, parent_id int NULL)');
    }

    private function preflight(?Resolutions $resolutions = null): Report
    {
        return app(Preflight::class)->run(app(SchemaMap::class), $resolutions ?? Resolutions::none());
    }

    private function only(string $code): Finding
    {
        $found = array_values(array_filter($this->preflight()->findings, static fn (Finding $f): bool => $f->code === $code));

        $this->assertCount(1, $found, "Čekal jsem právě jeden nález {$code}.");

        return $found[0];
    }

    /** @param  list<array<string, mixed>>  $resolutions */
    private function resolutionsFile(array $resolutions): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'resolutions');
        file_put_contents($path, (string) json_encode(['resolutions' => $resolutions]));

        return $path;
    }
}
