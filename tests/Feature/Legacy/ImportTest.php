<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\ImportLog;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Report;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Import of legacy data into the migrated Postgres, with the
 * administrator's decisions and deterministic conversions.
 */
class ImportTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->scratchResolutions();
        DB::statement("SET TIME ZONE 'UTC'");
    }

    public function test_values_become_the_target_types(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->boolean('flag');
            $table->decimal('amount', 14, 2);
            $table->timestampTz('at');
            $table->timestampTz('seen')->nullable();
            $table->macAddress('mac')->nullable();
            $table->geometry('gps', subtype: 'point', srid: 4326)->nullable();
            $table->binary('hash')->nullable();
            $table->date('born')->nullable();
        });
        DB::statement('ALTER TABLE probe ADD COLUMN net cidr');
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, flag tinyint(1) NOT NULL, amount double NOT NULL, at datetime NOT NULL, seen timestamp NULL, mac varchar(30) NULL, net varchar(20) NULL, netmask varchar(20) NULL, gps point NULL, hash binary(3) NULL, born date NULL)');
        DB::connection('legacy')->insert(
            "INSERT INTO probe VALUES (7, 1, 10.005, '2022-10-30 02:00:19', '2026-01-01 10:00:00', '', '10.0.0.0', '255.255.255.0', PointFromText('POINT(49.5 17.25)'), 0x7d0001, '0000-00-00')",
        );

        $this->import()->assertSuccessful();

        $row = DB::selectOne("SELECT flag, amount::text AS amount, (at AT TIME ZONE 'UTC')::text AS at, (seen AT TIME ZONE 'UTC')::text AS seen, mac, net::text AS net, ST_AsText(gps) AS gps, encode(hash, 'hex') AS hash, born FROM probe WHERE id = 7");
        $this->assertEquals((object) [
            'flag' => true,
            'amount' => '10.01',
            'at' => '2022-10-30 00:00:19',
            'seen' => '2026-01-01 10:00:00',
            'mac' => null,
            'net' => '10.0.0.0/24',
            'gps' => 'POINT(17.25 49.5)',
            'hash' => '7d0001',
            'born' => null,
        ], $row);
        $this->assertSame(8, DB::table('probe')->insertGetId(['flag' => false, 'amount' => 0, 'at' => now()]));
        $this->assertFalse(Schema::hasTable(ImportLog::TABLE));
    }

    public function test_decisions_are_carried_out_and_deleted_rows_take_their_children(): void
    {
        $this->parentChildAndGrandchild();
        Schema::create('probe_required', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('type');
        });
        Schema::create('probe_unique', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code')->unique();
        });
        $this->legacyTable('CREATE TABLE probe_required (id int NOT NULL PRIMARY KEY, type int NULL)');
        $this->legacyTable('CREATE TABLE probe_unique (id int NOT NULL PRIMARY KEY, code varchar(10) NOT NULL)');
        $this->legacyRows('probe_required', [['id' => 1, 'type' => null]]);
        $this->legacyRows('probe_unique', [['id' => 1, 'code' => 'a'], ['id' => 2, 'code' => 'a'], ['id' => 3, 'code' => 'b']]);

        $this->import([
            ['code' => 'reference.orphan', 'table' => 'probe_child', 'column' => 'parent_id', 'action' => 'delete-rows'],
            ['code' => 'value.required_null', 'table' => 'probe_required', 'column' => 'type', 'action' => 'set-value', 'value' => '42'],
            ['code' => 'unique.duplicate', 'table' => 'probe_unique', 'column' => 'code', 'action' => 'keep-lowest-id'],
        ])->assertSuccessful();

        $this->assertSame([6], DB::table('probe_child')->pluck('id')->all());
        $this->assertSame([2], DB::table('probe_grandchild')->pluck('id')->all());
        $this->assertSame(42, DB::table('probe_required')->value('type'));
        $this->assertSame([1, 3], DB::table('probe_unique')->orderBy('id')->pluck('id')->all());
    }

    public function test_a_table_pointing_at_itself_is_filled_in_after_it_is_loaded(): void
    {
        Schema::create('probe_node', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('parent_id')->nullable()->constrained('probe_node');
        });
        $this->legacyTable('CREATE TABLE probe_node (id int NOT NULL PRIMARY KEY, parent_id int NULL)');
        $this->legacyRows('probe_node', [['id' => 1, 'parent_id' => 2], ['id' => 2, 'parent_id' => null]]);

        $this->import()->assertSuccessful();

        $this->assertSame([1 => 2, 2 => null], DB::table('probe_node')->orderBy('id')->pluck('parent_id', 'id')->all());
    }

    public function test_a_target_that_already_holds_data_is_refused(): void
    {
        $this->parentChildAndGrandchild();
        DB::table('probe_parent')->insert(['id' => 1]);

        $this->import([['code' => 'reference.orphan', 'table' => 'probe_child', 'column' => 'parent_id', 'action' => 'delete-rows']])
            ->expectsOutputToContain('Cílová databáze už obsahuje data (probe_parent)')
            ->assertFailed();
    }

    public function test_nothing_is_loaded_while_a_blocker_is_open(): void
    {
        $this->parentChildAndGrandchild();

        $this->import()->assertFailed();

        $this->assertSame(0, DB::table('probe_parent')->count());
        $this->assertFalse(Schema::hasTable(ImportLog::TABLE));
    }

    public function test_an_interrupted_import_continues_where_it_stopped(): void
    {
        foreach (['probe_a', 'probe_z'] as $table) {
            Schema::create($table, static function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->text('note');
            });
            $this->legacyTable("CREATE TABLE {$table} (id int NOT NULL PRIMARY KEY, note text NOT NULL)");
        }
        // The failure must come from something preflight does not see: it reads no
        // `CHECK` constraint of the target, while the values it knows (NUL, length,
        // duplicates) block before the first row is written.
        DB::statement("ALTER TABLE probe_z ADD CONSTRAINT probe_z_note_check CHECK (note <> 'spadni')");
        $this->legacyRows('probe_a', [['id' => 1, 'note' => 'a']]);
        $this->legacyRows('probe_z', [['id' => 1, 'note' => 'spadni']]);

        $this->import()->expectsOutputToContain('probe_z')->assertFailed();

        $this->assertSame(1, DB::table('probe_a')->count());
        $this->assertSame(0, DB::table('probe_z')->count());

        DB::connection('legacy')->table('probe_z')->update(['note' => 'z']);

        $this->import()->expectsOutputToContain('probe_a')->assertSuccessful();

        $this->assertSame(['a', 'z'], [DB::table('probe_a')->value('note'), DB::table('probe_z')->value('note')]);
        $this->assertSame(1, DB::table('probe_a')->count());
    }

    /**
     * `swap-back` applies to the finding's column, not to the whole row.
     *
     * The legacy app stores coordinates swapped, so the conversion swaps the
     * axes; "these are already right" concerns the points of one column, and
     * a table may hold several.
     */
    public function test_keeping_the_axes_applies_to_the_column_it_was_decided_for(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->geometry('home', subtype: 'point', srid: 4326)->nullable();
            $table->geometry('work', subtype: 'point', srid: 4326)->nullable();
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, home point NULL, work point NULL)');
        // `home` is already swapped (longitude, latitude), so preflight finds it;
        // `work` is in the legacy order and the conversion must swap it.
        DB::connection('legacy')->insert(
            "INSERT INTO probe VALUES (1, PointFromText('POINT(17 49)'), PointFromText('POINT(50.5 16.5)'))",
        );

        $this->import([[
            'code' => 'gps.swapped', 'table' => 'probe', 'column' => 'home', 'action' => 'swap-back',
        ]])->assertSuccessful();

        $row = DB::selectOne('SELECT ST_AsText(home) AS home, ST_AsText(work) AS work FROM probe WHERE id = 1');

        $this->assertEquals((object) ['home' => 'POINT(17 49)', 'work' => 'POINT(16.5 50.5)'], $row);
    }

    /**
     * Two tables pointing at each other: `members.user_id` and
     * `users.member_id`. The cycle is cut on the column that may stay empty
     * for a while and is filled in by a separate step.
     */
    public function test_two_tables_that_point_at_each_other_are_both_loaded(): void
    {
        Schema::create('probe_m', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable();
        });
        Schema::create('probe_u', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('member_id');
        });
        Schema::table('probe_m', static function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('probe_u');
        });
        Schema::table('probe_u', static function (Blueprint $table): void {
            $table->foreign('member_id')->references('id')->on('probe_m');
        });
        $this->legacyTable('CREATE TABLE probe_m (id int NOT NULL PRIMARY KEY, user_id int NULL)');
        $this->legacyTable('CREATE TABLE probe_u (id int NOT NULL PRIMARY KEY, member_id int NOT NULL)');
        $this->legacyRows('probe_m', [['id' => 1, 'user_id' => 1]]);
        $this->legacyRows('probe_u', [['id' => 1, 'member_id' => 1]]);

        $this->import()->assertSuccessful();

        $this->assertEquals(1, DB::table('probe_m')->value('user_id'));
        $this->assertEquals(1, DB::table('probe_u')->value('member_id'));
    }

    /** Postgres takes no NUL byte in text; the administrator decides what happens to such text. */
    public function test_a_nul_byte_is_stripped_when_the_administrator_says_so(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('note');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, note text NOT NULL)');
        $this->legacyRows('probe', [['id' => 1, 'note' => "nul \0 bajt"]]);

        $this->import([[
            'code' => 'value.nul_byte', 'table' => 'probe', 'column' => 'note', 'action' => 'strip-nul',
        ]])->assertSuccessful();

        $this->assertSame('nul  bajt', DB::table('probe')->value('note'));
    }

    public function test_text_escaped_for_html_becomes_plain_and_is_decoded_once(): void
    {
        $this->plainTextTables();
        $this->legacyRows('comments', [
            ['id' => 1, 'text' => '&lt;b&gt; &amp;amp; &quot;x&quot; &#039;y&#039;'],
            ['id' => 2, 'text' => 'a & b'],
        ]);
        $this->legacyRows('messages_ip_addresses', [
            ['message_id' => 1, 'ip_address_id' => 7, 'comment' => 'dluh &gt; 300'],
            ['message_id' => 1, 'ip_address_id' => 8, 'comment' => null],
        ]);

        $this->import()->assertSuccessful();

        $this->assertSame([1 => '<b> &amp; "x" \'y\'', 2 => 'a & b'], DB::table('comments')->orderBy('id')->pluck('text', 'id')->all());
        $this->assertSame([7 => 'dluh > 300', 8 => null], DB::table('messages_ip_addresses')->orderBy('ip_address_id')->pluck('comment', 'ip_address_id')->all());

        $protocol = (string) file_get_contents(Config::string('freenetis.legacy_protocol'));
        $this->assertStringContainsString('"value.escaped_html comments.text (unescape)": 1', $protocol);
        $this->assertStringContainsString('"value.escaped_html messages_ip_addresses.comment (unescape)": 1', $protocol);
    }

    public function test_a_text_every_edit_escaped_again_is_decoded_whole(): void
    {
        $this->ticketsAndNotes();
        $this->legacyRows('probe', [['id' => 1, 'note' => '&amp;amp;quot;x'], ['id' => 2, 'note' => 'a & b']]);
        $this->legacyRows('tickets', [['id' => 1, 'title' => '&amp;amp;quot;x', 'comment' => '<b>&lt;5&amp;gt;</b>']]);

        $this->import()->assertSuccessful();

        $this->assertSame([1 => '"x', 2 => 'a & b'], DB::table('probe')->orderBy('id')->pluck('note', 'id')->all());
        $this->assertSame('&amp;quot;x', DB::table('tickets')->value('title'), 'Its form decodes what it prints, so one layer is all there is.');
        $this->assertSame('<b>&lt;5&amp;gt;</b>', DB::table('tickets')->value('comment'), 'HTML stays as it is.');

        $protocol = (string) file_get_contents(Config::string('freenetis.legacy_protocol'));
        $this->assertStringContainsString('"value.escaped_html_repeatedly probe.note (unescape-all)": 1', $protocol);
        $this->assertStringContainsString('"value.escaped_html tickets.title (unescape)": 1', $protocol);
    }

    public function test_two_names_that_decoding_makes_one_are_decided_before_the_import(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->citext('name')->nullable()->unique();
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, name varchar(50) NULL, UNIQUE KEY (name))');
        $this->legacyRows('probe', [['id' => 1, 'name' => 'A & B'], ['id' => 2, 'name' => 'a &amp; b'], ['id' => 3, 'name' => 'C &amp; D'], ['id' => 4, 'name' => null]]);

        $this->import()->assertFailed();
        $this->assertSame(0, DB::table('probe')->count());

        $this->import([[
            'code' => 'unique.duplicate', 'table' => 'probe', 'column' => 'name', 'action' => 'set-null',
        ]])->assertSuccessful();

        $this->assertSame([1 => 'A & B', 2 => null, 3 => 'C & D', 4 => null], DB::table('probe')->orderBy('id')->pluck('name', 'id')->all());
    }

    public function test_a_value_the_administrator_supplied_is_not_decoded(): void
    {
        $this->plainTextTables();
        $this->legacyRows('comments', [['id' => 1, 'text' => "&lt;b&gt; \0"]]);

        $this->import([[
            'code' => 'value.nul_byte', 'table' => 'comments', 'column' => 'text', 'action' => 'set-value', 'value' => 'píše se &lt;',
        ]])->assertSuccessful();

        $this->assertSame('píše se &lt;', DB::table('comments')->value('text'));
    }

    /**
     * Resuming is allowed only under the same decisions: the loaded tables
     * carry the earlier ones, and the decisions file exists so that the trial
     * and the real run end the same.
     */
    public function test_an_interrupted_import_refuses_to_continue_under_other_decisions(): void
    {
        foreach (['probe_a', 'probe_z'] as $table) {
            Schema::create($table, static function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->text('note');
            });
            $this->legacyTable("CREATE TABLE {$table} (id int NOT NULL PRIMARY KEY, note text NOT NULL)");
        }
        DB::statement("ALTER TABLE probe_z ADD CONSTRAINT probe_z_note_check CHECK (note <> 'spadni')");
        $this->legacyRows('probe_a', [['id' => 1, 'note' => 'a']]);
        $this->legacyRows('probe_z', [['id' => 1, 'note' => 'spadni']]);

        $this->import()->assertFailed();

        $this->import([[
            'code' => 'value.zero_date', 'table' => 'probe_a', 'column' => 'note',
            'action' => 'set-value', 'value' => 'cokoliv',
        ]])->expectsOutputToContain('Rozhodnutí se od přerušeného běhu změnila')->assertFailed();

        $this->assertSame(1, DB::table('probe_a')->count());
    }

    /**
     * A finding that names no rows stops the import before the first write;
     * it used to show only at its table, halfway through the conversion.
     */
    public function test_a_decision_that_cannot_be_carried_out_stops_before_the_first_write(): void
    {
        foreach (['probe_a', 'probe_z'] as $table) {
            Schema::create($table, static function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->text('note')->nullable();
            });
            $this->legacyTable("CREATE TABLE {$table} (id int NOT NULL PRIMARY KEY, note text NULL)");
        }
        $this->legacyRows('probe_a', [['id' => 1, 'note' => 'a']]);

        $report = new Report([
            new Finding('value.required_null', Severity::Blocker, 'nález bez řádků', 'probe_z', 'note', 1)
                ->resolvedBy('delete-rows'),
        ]);

        try {
            app(Importer::class)->run($report, Resolutions::none());
            $this->fail('Import měl odmítnout rozhodnutí, které nejde provést.');
        } catch (ImportFailure $failure) {
            $this->assertStringContainsString('probe_z', $failure->getMessage());
        }

        $this->assertSame(0, DB::table('probe_a')->count());
        $this->assertFalse(Schema::hasTable(ImportLog::TABLE));
    }

    /**
     * Nothing is loaded into a target without the new schema.
     *
     * Tables pair by name, so over an unmigrated database the intersection is
     * empty, and the import used to report success having loaded nothing.
     */
    public function test_an_import_with_nothing_to_pair_refuses_instead_of_reporting_success(): void
    {
        $this->legacyTable('CREATE TABLE only_in_the_old_version (id int NOT NULL PRIMARY KEY)');

        $this->import()->assertFailed();
    }

    /** @param  list<array<string, mixed>>  $resolutions */
    private function import(array $resolutions = []): PendingCommand
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'resolutions');
        file_put_contents($path, (string) json_encode(['resolutions' => $resolutions]));
        config(['freenetis.legacy_protocol' => $path.'.protocol.json']);

        $pending = $this->artisan('freenetis:legacy:import', ['--resolutions' => $path]);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    /** The two tables the conversion decodes, without the references the test does not need. */
    private function plainTextTables(): void
    {
        Schema::drop('comments');
        Schema::create('comments', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('text');
        });
        Schema::drop('messages_ip_addresses');
        Schema::create('messages_ip_addresses', static function (Blueprint $table): void {
            $table->bigInteger('message_id');
            $table->bigInteger('ip_address_id');
            $table->text('comment')->nullable();
            $table->primary(['message_id', 'ip_address_id']);
        });
        $this->legacyTable('CREATE TABLE comments (id int NOT NULL PRIMARY KEY, text text NOT NULL)');
        $this->legacyTable('CREATE TABLE messages_ip_addresses (message_id int NOT NULL, ip_address_id int NOT NULL, comment text NULL, PRIMARY KEY (message_id, ip_address_id))');
    }

    private function ticketsAndNotes(): void
    {
        DB::statement('DROP TABLE tickets CASCADE');
        Schema::create('tickets', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('title');
            $table->text('comment');
        });
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('note');
        });
        $this->legacyTable('CREATE TABLE tickets (id int NOT NULL PRIMARY KEY, title varchar(255) NOT NULL, comment text NOT NULL)');
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, note text NOT NULL)');
    }

    private function parentChildAndGrandchild(): void
    {
        Schema::create('probe_parent', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        Schema::create('probe_child', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('parent_id')->nullable()->constrained('probe_parent');
        });
        Schema::create('probe_grandchild', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('child_id')->constrained('probe_child')->cascadeOnDelete();
        });
        $this->legacyTable('CREATE TABLE probe_parent (id int NOT NULL PRIMARY KEY)');
        $this->legacyTable('CREATE TABLE probe_child (id int NOT NULL PRIMARY KEY, parent_id int NULL)');
        $this->legacyTable('CREATE TABLE probe_grandchild (id int NOT NULL PRIMARY KEY, child_id int NOT NULL)');
        $this->legacyRows('probe_parent', [['id' => 1]]);
        $this->legacyRows('probe_child', [['id' => 5, 'parent_id' => 99], ['id' => 6, 'parent_id' => 1]]);
        $this->legacyRows('probe_grandchild', [['id' => 1, 'child_id' => 5], ['id' => 2, 'child_id' => 6]]);
    }
}
