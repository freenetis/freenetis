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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\TestCase;

/**
 * Import (F2b.2, 5.8): data ze staré databáze do zmigrovaného Postgresu,
 * s rozhodnutími správce a deterministickými převody.
 */
class ImportTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase;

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
        // Pád musí přijít z něčeho, co preflight nevidí — podmínku `CHECK`
        // v cíli nečte, zatímco hodnoty, které zná (NUL, délka, duplicita),
        // blokuje dřív, než se zapíše první řádek.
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
     * `swap-back` platí pro sloupec nálezu, ne pro celý řádek.
     *
     * Stará verze ukládá souřadnice prohozeně (9.1 K10), takže se převod
     * osy prohazuje; rozhodnutí „tyhle už jsou správně" se týká bodů
     * v jednom sloupci — tabulka jich může nést víc.
     */
    public function test_keeping_the_axes_applies_to_the_column_it_was_decided_for(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->geometry('home', subtype: 'point', srid: 4326)->nullable();
            $table->geometry('work', subtype: 'point', srid: 4326)->nullable();
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, home point NULL, work point NULL)');
        // `home` je už prohozený (délka, šířka), takže ho preflight najde;
        // `work` je v pořadí staré verze a převod ho prohodit má.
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
     * Dvě tabulky, které na sebe ukazují navzájem — `members.user_id` ↔
     * `users.member_id`. Cyklus se rozetne na sloupci, který smí být chvíli
     * prázdný, a doplní se samostatným krokem.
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

    /** Bajt NUL Postgres v textu neunese; o tom, co s takovým textem, rozhoduje správce. */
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

    /**
     * Pokračovat se smí jen pod týmiž rozhodnutími.
     *
     * Nahrané tabulky nesou ta dřívější, takže by převod vznikl napůl podle
     * jedněch a napůl podle druhých — a soubor rozhodnutí je právě proto,
     * aby zkušební i ostrý běh dopadly stejně.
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
     * Nález, který nejmenuje řádky, zastaví import před prvním zápisem.
     *
     * Dřív se to poznalo až u té tabulky, tedy v půlce převodu a s hotovými
     * kroky za sebou.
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
            (new Finding('value.required_null', Severity::Blocker, 'nález bez řádků', 'probe_z', 'note', 1))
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
     * Do cíle bez schématu nové verze se nenahrává.
     *
     * Tabulky se párují podle jména, takže nad nezmigrovanou databází je
     * průnik prázdný — a import bez tohoto odmítnutí ohlásil „Import je
     * hotový" a nenahrál nic.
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
