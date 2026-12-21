<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\FileStore;
use App\Legacy\Files\FileSync;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * File transfer: content named by its SHA-256, the database reconciled with
 * the disk, `files.path` as the key in the new storage.
 */
class FilesTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    private string $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->scratchResolutions();
        Storage::fake('files');

        $this->source = sys_get_temp_dir().'/freenetis-upload-'.bin2hex(random_bytes(6));
        $this->onDisk('address_points_photos/4327/Vyhled 1.JPG', 'fotka');
        $this->onDisk('address_points_photos/4327/kopie.jpg', 'fotka');
        $this->onDisk('tickets_attachments/22810/screeen z aircontr..png', 'snímek');
        $this->onDisk('tickets_attachments/1/prepsany.pdf', 'jiný obsah');
        $this->onDisk('nikdo/neodkazuje.txt', 'zbytek');
        file_put_contents(dirname($this->source).'/mimo-strom.txt', 'venku');

        $this->legacyTable("CREATE TABLE files (id int NOT NULL PRIMARY KEY, name varchar(255) NOT NULL, mime varchar(50) NOT NULL, size bigint NOT NULL, hash binary(20) NOT NULL, path varchar(255) NOT NULL, created datetime NOT NULL DEFAULT '2020-01-01 00:00:00')");
        $this->file(1, 'address_points_photos/4327/Vyhled 1.JPG', 'fotka');
        $this->file(2, 'address_points_photos/4327/kopie.jpg', 'fotka');
        $this->file(3, 'tickets_attachments/22810/screeen z aircontr..png', 'snímek');
        $this->file(4, 'tickets_attachments/1/prepsany.pdf', 'původní obsah');
        $this->file(5, 'address_points_photos/9/smazana.jpg', 'nic');
        $this->file(6, '../mimo-strom.txt', 'venku');
    }

    /** The command enters no tenant: the files go to the first one, which the import fills. */
    public function test_content_is_stored_under_its_hash_and_duplicates_merge(): void
    {
        app(Tenancy::class)->resume(null);
        $this->files()->assertSuccessful();
        app(Tenancy::class)->enter($this->tenant);

        $manifest = FileManifest::load(Config::string('freenetis.legacy_files_manifest'));
        $key = FileStore::key($this->tenant->id, hash('sha256', 'fotka'));

        $this->assertSame([$key, $key], [$manifest->entry(1)?->key, $manifest->entry(2)?->key]);
        $this->assertSame('fotka', Storage::disk('files')->get($key));
        $this->assertNull($manifest->entry(5)?->key);
        $this->assertNull($manifest->entry(6)?->key, 'Cesta, která vede ze starého stromu ven, se nečte.');
        $this->assertSame(['files' => 1, 'bytes' => 6], $manifest->unreferenced());
        $this->assertCount(3, Storage::disk('files')->allFiles());
    }

    public function test_a_second_run_reads_only_what_changed(): void
    {
        $sync = app(FileSync::class);
        $manifest = Config::string('freenetis.legacy_files_manifest');
        $sync->run($this->source, $manifest);

        $this->onDisk('tickets_attachments/1/prepsany.pdf', 'původní obsah');
        touch($this->source.'/tickets_attachments/1/prepsany.pdf', time() + 60);
        $again = $sync->run($this->source, $manifest);

        $this->assertSame([1, 3, 2], [$again->copied, $again->unchanged, $again->missing]);
    }

    public function test_the_preflight_sorts_the_records_into_the_piles_of_the_plan(): void
    {
        $this->assertSame(['files.not_synced' => [1, 2, 3, 4, 5]], $this->piles());

        $this->files()->assertSuccessful();

        $this->assertSame(['files.missing' => [5, 6], 'files.changed' => [4], 'files.unreferenced' => []], $this->piles());
    }

    public function test_the_import_turns_paths_into_storage_keys_as_decided(): void
    {
        $this->files()->assertSuccessful();

        $this->command('freenetis:legacy:import', ['--resolutions' => $this->decisions([
            ['code' => 'files.missing', 'table' => 'files', 'column' => 'path', 'action' => 'keep-record'],
            ['code' => 'files.changed', 'table' => 'files', 'column' => 'path', 'action' => 'take-disk'],
        ])])->assertSuccessful();

        $rows = [];

        foreach (DB::table('files')->orderBy('id')->get(['id', 'path', 'size', DB::raw("encode(hash, 'hex') AS sha1")]) as $row) {
            $rows[] = [$row->path, $row->size, $row->sha1];
        }

        $rows = array_combine([1, 2, 3, 4, 5, 6], $rows);

        $photo = FileStore::key($this->tenant->id, hash('sha256', 'fotka'));
        $this->assertSame([$photo, $photo, null], [$rows[1][0], $rows[2][0], $rows[5][0]]);
        $this->assertSame([FileStore::key($this->tenant->id, hash('sha256', 'jiný obsah')), strlen('jiný obsah'), sha1('jiný obsah')], $rows[4]);
    }

    /**
     * A record without content keeps what the legacy database says of the
     * file: under "do not take the content", overwritten size and hash would
     * describe something that exists nowhere.
     */
    public function test_a_record_kept_without_its_content_keeps_what_the_old_database_said(): void
    {
        $this->files()->assertSuccessful();

        $this->command('freenetis:legacy:import', ['--resolutions' => $this->decisions([
            ['code' => 'files.missing', 'table' => 'files', 'column' => 'path', 'action' => 'keep-record'],
            ['code' => 'files.changed', 'table' => 'files', 'column' => 'path', 'action' => 'keep-record'],
        ])])->assertSuccessful();

        $row = DB::table('files')
            ->where('id', 4)
            ->select(['path', 'size', DB::raw("encode(hash, 'hex') AS sha1")])
            ->first();

        $this->assertIsObject($row);
        $this->assertNull($row->path);
        $this->assertEquals(strlen('původní obsah'), $row->size);
        $this->assertSame(sha1('původní obsah'), $row->sha1);
    }

    public function test_stored_content_is_checked_against_its_name(): void
    {
        $this->files()->assertSuccessful();
        $this->files(['--verify' => true])->assertSuccessful();

        // Same length, different content: the size does not show it, the name does.
        Storage::disk('files')->put(FileStore::key($this->tenant->id, hash('sha256', 'snímek')), 'jiné!!');

        $this->files(['--verify' => true])
            ->expectsOutputToContain('nesouhlasí se jménem u záznamů: 3')
            ->assertFailed();
    }

    /**
     * Verification also compares counts and size with the transfer report: a
     * file missing from the storage passes the name check as undamaged,
     * there being nothing to read.
     */
    public function test_verification_misses_a_file_that_is_not_in_the_store(): void
    {
        $this->files()->assertSuccessful();

        Storage::disk('files')->delete(FileStore::key($this->tenant->id, hash('sha256', 'snímek')));

        $this->files(['--verify' => true])
            ->expectsOutputToContain('Pod klíčem nic neleží u záznamů: 3')
            ->assertFailed();
    }

    public function test_a_leftover_of_an_interrupted_transfer_does_not_stay_in_the_store(): void
    {
        Storage::disk('files')->put('.incoming-6e65636f', 'půlka souboru');

        $this->files()->assertSuccessful();

        $this->assertFalse(Storage::disk('files')->exists('.incoming-6e65636f'));
    }

    public function test_the_wizard_carries_the_files_before_the_preflight_and_asks_about_the_piles(): void
    {
        $this->command('freenetis:migrate-from-legacy')
            ->expectsConfirmation('Zkontrolovat starou databázi?', 'yes')
            ->expectsConfirmation('Přenést soubory staré instalace?', 'yes')
            ->expectsQuestion('Kde leží soubory staré instalace?', $this->source)
            ->expectsConfirmation('Pokračovat?', 'yes')
            ->expectsChoice('Co s tím má převod udělat?', 'keep-record', ['keep-record', 'delete-rows', 'later', 'Záznam ponechat, soubor označit jako nedostupný', 'Smazat postižené řádky', 'Rozhodnu později'])
            ->expectsChoice('Co s tím má převod udělat?', 'take-disk', ['take-disk', 'keep-record', 'delete-rows', 'later', 'Přenést soubor tak, jak je na disku (opraví velikost a součet v záznamu)', 'Záznam ponechat, soubor označit jako nedostupný', 'Smazat postižené řádky', 'Rozhodnu později'])
            ->expectsChoice('Co dál?', 'quit', ['convert', 'change', 'quit', 'Pokračovat k převodu', 'Rozhodnout nebo změnit rozhodnutí', 'Skončit — rozhodnutí zůstanou uložená'])
            ->assertSuccessful();

        $this->assertFalse(FileManifest::load(Config::string('freenetis.legacy_files_manifest'))->isEmpty());
    }

    /** @param  array<string, mixed>  $options */
    private function files(array $options = []): PendingCommand
    {
        return $this->command('freenetis:legacy:files', $options === [] ? ['source' => $this->source] : $options);
    }

    /** @param  array<string, mixed>  $arguments */
    private function command(string $name, array $arguments = []): PendingCommand
    {
        $pending = $this->artisan($name, $arguments);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    /** @return array<string, list<int|string>> */
    private function piles(): array
    {
        $report = app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none());
        $piles = [];

        foreach ($report->findings as $finding) {
            if (in_array($finding->code, ['files.not_synced', 'files.missing', 'files.changed', 'files.unreferenced'], true)) {
                $piles[$finding->code] = $finding->code === 'files.unreferenced' ? [] : $finding->sample;
            }
        }

        return $piles;
    }

    /** @param  list<array<string, string>>  $decisions */
    private function decisions(array $decisions): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'resolutions');
        file_put_contents($path, (string) json_encode(['resolutions' => $decisions]));

        return $path;
    }

    private function onDisk(string $path, string $content): void
    {
        $file = $this->source.'/'.$path;

        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0o777, true);
        }

        file_put_contents($file, $content);
    }

    private function file(int $id, string $path, string $content): void
    {
        $this->legacyRows('files', [['id' => $id, 'name' => basename($path), 'mime' => 'image/jpeg', 'size' => strlen($content), 'hash' => sha1($content, true), 'path' => $path]]);
    }
}
