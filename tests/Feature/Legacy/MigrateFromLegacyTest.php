<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Decision;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\TargetColumn;
use App\Legacy\Schema\TargetSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use RuntimeException;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * The conversion wizard: the installation's administrator decides on
 * blocking findings and the wizard remembers the decisions.
 */
class MigrateFromLegacyTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    private const string START = 'Zkontrolovat starou databázi?';

    private const string NOTICES = 'Pokračovat?';

    private const string ACTION = 'Co s tím má převod udělat?';

    private const string NEXT = 'Co dál?';

    private string $resolutions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->resolutions = $this->scratchResolutions();
    }

    public function test_the_wizard_asks_about_a_blocker_and_remembers_the_answer(): void
    {
        $this->orphan();

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'set-null', ['set-null', 'delete-rows', 'later', 'Smazat postižené řádky', 'Vyprázdnit odkaz (NULL), řádky ponechat', 'Rozhodnu později'])
            ->expectsChoice(self::NEXT, 'convert', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsConfirmation($this->importQuestion(), 'no')
            ->assertSuccessful();

        $decision = Resolutions::load($this->resolutions)->decisionFor($this->finding());
        $this->assertSame('set-null', $decision?->action);
    }

    public function test_the_next_run_asks_only_about_what_is_new_and_then_loads_the_data(): void
    {
        $this->orphan();
        $this->legacyRows('probe_parent', [['id' => 1]]);
        $this->legacyRows('probe_child', [['id' => 2, 'parent_id' => 1]]);
        Resolutions::none()->with(new Decision('reference.orphan', 'probe_child', 'parent_id', 'delete-rows'))->save($this->resolutions);
        config(['freenetis.legacy_protocol' => dirname($this->resolutions).'/protocol.json']);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::NEXT, 'convert', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsConfirmation($this->importQuestion(), 'yes')
            ->expectsOutputToContain('sedí na starou')
            ->assertSuccessful();

        $this->assertSame([2], DB::table('probe_child')->pluck('id')->all());
        $this->assertFileExists(dirname($this->resolutions).'/protocol.json');
    }

    public function test_a_decision_can_be_changed_before_the_conversion(): void
    {
        $this->orphan();
        Resolutions::none()->with(new Decision('reference.orphan', 'probe_child', 'parent_id', 'delete-rows'))->save($this->resolutions);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::NEXT, 'change', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsChoice('Který nález?', '#0', ['#0', 'probe_child.parent_id — Smazat postižené řádky'])
            ->expectsChoice(self::ACTION, 'set-null', ['set-null', 'delete-rows', 'later', 'Smazat postižené řádky', 'Vyprázdnit odkaz (NULL), řádky ponechat', 'Nechat beze změny'])
            ->expectsChoice(self::NEXT, 'convert', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsConfirmation($this->importQuestion(), 'no')
            ->assertSuccessful();

        $this->assertSame('set-null', Resolutions::load($this->resolutions)->decisionFor($this->finding())?->action);
    }

    public function test_deleting_rows_that_others_depend_on_asks_about_those_too(): void
    {
        $this->orphan();
        Schema::create('probe_kept', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('child_id')->constrained('probe_child');
        });
        $this->legacyTable('CREATE TABLE probe_kept (id int NOT NULL PRIMARY KEY, child_id int NOT NULL)');
        $this->legacyRows('probe_kept', [['id' => 1, 'child_id' => 1]]);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'delete-rows', ['set-null', 'delete-rows', 'later', 'Smazat postižené řádky', 'Vyprázdnit odkaz (NULL), řádky ponechat', 'Rozhodnu později'])
            ->expectsChoice(self::ACTION, 'delete-rows', ['delete-rows', 'later', 'Smazat postižené řádky', 'Rozhodnu později'])
            ->expectsChoice(self::NEXT, 'quit', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->assertSuccessful();

        $cascade = new Finding('reference.cascade', Severity::Blocker, '', 'probe_kept', 'child_id');
        $this->assertSame('delete-rows', Resolutions::load($this->resolutions)->decisionFor($cascade)?->action);
    }

    public function test_tables_that_are_not_carried_over_can_be_exported_first(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
        $this->legacyTable('CREATE TABLE probe_gone (id int NOT NULL PRIMARY KEY, note varchar(20) NULL)');
        $this->legacyRows('probe_gone', [['id' => 1, 'note' => 'a, "b"']]);
        config(['freenetis.legacy_protocol' => dirname($this->resolutions).'/protocol.json']);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsConfirmation('Vyexportovat nepřenášené tabulky (1) do CSV?', 'yes')
            ->expectsConfirmation($this->importQuestion(), 'no')
            ->assertSuccessful();

        $this->assertSame("id,note\n1,\"a, \"\"b\"\"\"\n", file_get_contents(dirname($this->resolutions).'/left-behind/probe_gone.csv'));
    }

    public function test_a_value_to_fill_in_is_asked_for_and_kept(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('type');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY, type int NULL)');
        $this->legacyRows('probe', [['id' => 3, 'type' => null]]);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'set-value', ['set-value', 'delete-rows', 'later', 'Smazat postižené řádky', 'Doplnit hodnotu, kterou zadám', 'Rozhodnu později'])
            ->expectsQuestion('Jakou hodnotu doplnit?', '42')
            ->expectsChoice(self::NEXT, 'convert', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsConfirmation($this->importQuestion(), 'no')
            ->assertSuccessful();

        $saved = json_decode((string) file_get_contents($this->resolutions), true);
        $this->assertIsArray($saved);
        $this->assertSame([['code' => 'value.required_null', 'table' => 'probe', 'column' => 'type', 'action' => 'set-value', 'value' => '42']], $saved['resolutions'] ?? null);
    }

    /**
     * For settings the wizard asks by the catalogue, not by the target column.
     *
     * The target has no `config`, so the general path would offer no type and
     * validate nothing, and a value the type refuses would stop the conversion
     * in the last import step.
     */
    public function test_a_setting_is_asked_about_with_its_type_from_the_catalogue(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        $this->legacyTable('CREATE TABLE probe (id int NOT NULL PRIMARY KEY)');
        $this->legacyRows('config', [['name' => 'allowed_subnets_default_count', 'value' => 'tři']]);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'set-value', ['keep', 'set-value', 'later', 'Nechat výchozí hodnotu z katalogu', 'Doplnit hodnotu, kterou zadám', 'Rozhodnu později'])
            ->expectsQuestion('Jakou hodnotu doplnit?', '9')
            ->expectsChoice(self::NEXT, 'quit', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->assertSuccessful();

        $saved = json_decode((string) file_get_contents($this->resolutions), true);
        $this->assertIsArray($saved);
        $this->assertSame([['code' => 'setting.not_its_type', 'table' => 'config', 'column' => 'allowed_subnets_default_count', 'action' => 'set-value', 'value' => '9']], $saved['resolutions'] ?? null);
    }

    public function test_putting_a_decision_off_leaves_the_conversion_blocked(): void
    {
        $this->orphan();

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'later', ['set-null', 'delete-rows', 'later', 'Smazat postižené řádky', 'Vyprázdnit odkaz (NULL), řádky ponechat', 'Rozhodnu později'])
            ->expectsChoice(self::NEXT.' Nerozhodnuto: 1', 'quit', ['change', 'quit', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->assertFailed();

        $this->assertFileDoesNotExist($this->resolutions);
    }

    public function test_emptying_a_required_column_is_not_offered(): void
    {
        Schema::create('probe_parent', static function (Blueprint $table): void {
            $table->bigIncrements('id');
        });
        Schema::create('probe_child', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('parent_id')->constrained('probe_parent');
        });
        $this->legacyTable('CREATE TABLE probe_parent (id int NOT NULL PRIMARY KEY)');
        $this->legacyTable('CREATE TABLE probe_child (id int NOT NULL PRIMARY KEY, parent_id int NOT NULL)');
        $this->legacyRows('probe_child', [['id' => 1, 'parent_id' => 99]]);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->expectsConfirmation(self::NOTICES, 'yes')
            ->expectsChoice(self::ACTION, 'delete-rows', ['delete-rows', 'later', 'Smazat postižené řádky', 'Rozhodnu později'])
            ->expectsChoice(self::NEXT, 'convert', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->expectsConfirmation($this->importQuestion(), 'no')
            ->assertSuccessful();
    }

    public function test_what_no_decision_can_fix_stops_the_wizard_before_any_question(): void
    {
        $this->orphan();
        DB::connection('legacy')->table('config')->update(['value' => '1.0.0']);

        $this->wizard()
            ->expectsConfirmation(self::START, 'yes')
            ->assertFailed();
    }

    public function test_without_interaction_it_only_reads_the_file(): void
    {
        $this->orphan();

        $this->wizard(['--no-interaction' => true])->assertFailed();

        Resolutions::none()->with(new Decision('reference.orphan', 'probe_child', 'parent_id', 'delete-rows'))->save($this->resolutions);

        config(['freenetis.legacy_protocol' => dirname($this->resolutions).'/protocol.json']);

        $this->wizard(['--no-interaction' => true])->assertSuccessful();

        $this->assertSame(0, DB::table('probe_child')->count());
    }

    public function test_a_broken_file_is_refused_not_overwritten(): void
    {
        mkdir(dirname($this->resolutions));
        file_put_contents($this->resolutions, '{"resolutions": [');

        $this->wizard()->assertFailed();

        $this->assertSame('{"resolutions": [', file_get_contents($this->resolutions));
    }

    public function test_the_target_column_decides_which_value_it_accepts(): void
    {
        Schema::create('probe', static function (Blueprint $table): void {
            $table->integer('size');
            $table->string('code', 3);
            $table->ipAddress('address');
        });

        $target = app(TargetSchema::class);
        $column = static fn (string $name): TargetColumn => $target->column('probe', $name) ?? throw new RuntimeException($name);

        $this->assertTrue($target->accepts($column('size'), '42'));
        $this->assertFalse($target->accepts($column('size'), 'abc'));
        $this->assertFalse($target->accepts($column('size'), '99999999999'));
        $this->assertFalse($target->accepts($column('code'), 'abcd'));
        $this->assertTrue($target->accepts($column('address'), '10.0.0.1'));
        $this->assertFalse($target->accepts($column('address'), '10.0.0'));
        $this->assertSame(0, DB::table('probe')->count(), 'Po odmítnuté hodnotě transakce testu žije dál.');
    }

    private function importQuestion(): string
    {
        $setting = static function (string $key): string {
            $value = config("database.connections.pgsql.{$key}");

            return is_scalar($value) ? (string) $value : '';
        };

        return "Nahrát data do pgsql://{$setting('host')}:{$setting('port')}/{$setting('database')}?";
    }

    /** @param  array<string, mixed>  $arguments */
    private function wizard(array $arguments = []): PendingCommand
    {
        $pending = $this->artisan('freenetis:migrate-from-legacy', $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    private function orphan(): void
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
        $this->legacyRows('probe_child', [['id' => 1, 'parent_id' => 99]]);
    }

    private function finding(): Finding
    {
        return new Finding('reference.orphan', Severity::Blocker, '', 'probe_child', 'parent_id');
    }
}
